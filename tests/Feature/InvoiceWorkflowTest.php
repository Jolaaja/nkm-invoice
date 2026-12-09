<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'staff', array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'password' => 'TestPassword123!', ...$attributes]);
    }

    private function customer(User $owner, array $attributes = []): Customer
    {
        return Customer::query()->create([
            'created_by' => $owner->id,
            'name' => 'PT Contoh Pelanggan',
            'email' => 'billing@example.test',
            'phone' => '021-5550101',
            'address' => 'Jakarta',
            ...$attributes,
        ]);
    }

    private function profile(): CompanyProfile
    {
        return CompanyProfile::query()->create([
            'name' => 'CV Nadia Karya Mandiri',
            'business_description' => CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION,
            'address' => 'Jakarta, Indonesia',
            'email' => 'nkm@example.test',
            'phone' => '021-5550123',
            'payment_instructions' => 'Transfer ke rekening NKM.',
        ]);
    }

    private function invoicePayload(Customer $customer, array $overrides = []): array
    {
        return [
            'customer_id' => $customer->id,
            'issued_at' => '2026-12-09',
            'due_at' => '2026-12-23',
            'payment_terms' => 'Pembayaran dalam 14 hari.',
            'notes' => 'Terima kasih.',
            'items' => [
                ['description' => 'Jasa konsultasi', 'quantity' => '1.5', 'unit_price' => '100000'],
                ['description' => 'Laporan', 'quantity' => '1', 'unit_price' => '25000'],
            ],
            ...$overrides,
        ];
    }

    private function createIssuedInvoice(User $owner, Customer $customer): Invoice
    {
        $this->profile();
        $this->actingAs($owner)
            ->post(route('invoices.store'), $this->invoicePayload($customer))
            ->assertRedirect();
        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $this->post(route('invoices.issue', $invoice))->assertRedirect();

        return $invoice->fresh();
    }

    public function test_guests_cannot_view_invoice_or_pdf_and_staff_cannot_open_admin_pages(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);

        auth()->logout();
        $this->get(route('invoices.show', $invoice))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf', $invoice))->assertRedirect(route('login'));
        $this->actingAs($this->user())->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_inactive_accounts_cannot_log_in_and_are_logged_out_on_next_request(): void
    {
        $staff = $this->user('staff', ['is_active' => false]);

        $this->post(route('login.store'), ['email' => $staff->email, 'password' => 'TestPassword123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = $this->user();
        $this->actingAs($active)->get(route('dashboard'))->assertOk();
        $active->update(['is_active' => false]);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
            ->assertStatus(429);
    }

    public function test_stored_password_recovery_sends_a_token_without_disclosing_account_existence(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status');
    }

    public function test_valid_password_reset_token_updates_credentials_and_allows_login(): void
    {
        $user = $this->user();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'passphrasepanjang',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_admin_setup_accepts_a_long_passphrase_without_character_composition_rules(): void
    {
        $this->artisan('nkm-invoice:create-admin')
            ->expectsQuestion('Nama Admin', 'Admin NKM')
            ->expectsQuestion('Email Admin', 'admin.nkm@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'passphrasepanjang')
            ->expectsQuestion('Ulangi kata sandi', 'passphrasepanjang')
            ->expectsOutput('Akun Admin dibuat.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'name' => 'Admin NKM',
            'email' => 'admin.nkm@example.test',
            'role' => 'admin',
        ]);
    }

    public function test_staff_and_admin_pages_render_for_their_authorized_roles(): void
    {
        $staff = $this->user();
        $this->customer($staff);
        $this->actingAs($staff)->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Rincian barang atau jasa')
            ->assertSee('PRATINJAU LANGSUNG')
            ->assertSee('preview-total')
            ->assertSee('editor-tab-preview');
        $this->get(route('customers.index'))->assertOk()->assertSee('PT Contoh Pelanggan');

        $this->actingAs($this->user('admin'))->get(route('admin.company.edit'))->assertOk()->assertSee('Profil perusahaan')->assertSee(CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Tambahkan staf');
        $this->get(route('admin.change-requests.index'))->assertOk()->assertSee('Tidak ada permintaan tertunda');
    }

    public function test_draft_is_saved_with_server_calculated_totals_and_can_be_edited(): void
    {
        $staff = $this->user();
        $customer = $this->customer($staff);
        $payload = $this->invoicePayload($customer, ['total' => 1, 'subtotal' => 1]);

        $this->actingAs($staff)->post(route('invoices.store'), $payload)
            ->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('draft', $invoice->status);
        $this->assertNull($invoice->number);
        $this->assertSame(175000, $invoice->total);
        $this->assertSame(150000, $invoice->items()->firstOrFail()->line_total);

        $payload['items'][0]['unit_price'] = '200000';
        $this->put(route('invoices.update', $invoice), $payload)->assertRedirect();
        $this->assertSame(325000, $invoice->fresh()->total);
        $this->assertDatabaseHas('invoice_activities', ['invoice_id' => $invoice->id, 'event' => 'draft_updated']);
    }

    public function test_admin_can_update_company_business_description_and_invoice_history_can_be_filtered_by_dates(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->put(route('admin.company.update'), [
            'name' => 'CV Nadia Karya Mandiri',
            'business_description' => 'Operasional Tambang | Keuangan | Logistik',
            'address' => 'Jakarta, Indonesia',
            'email' => 'nkm@example.test',
            'phone' => '021-5550123',
            'payment_instructions' => 'Transfer ke rekening NKM.',
        ])->assertRedirect();
        $this->assertDatabaseHas('company_profiles', [
            'business_description' => 'Operasional Tambang | Keuangan | Logistik',
        ]);

        $staff = $this->user();
        $customer = $this->customer($staff);
        $this->actingAs($staff);
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['issued_at' => '2026-12-09']))->assertRedirect();
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['issued_at' => '2026-12-10']))->assertRedirect();

        $this->get(route('invoices.index', ['from' => '2026-12-10', 'to' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Draft #2')
            ->assertDontSee('Draft #1')
            ->assertSee('invoice-mobile-list');
    }

    public function test_staff_cannot_use_another_staffs_customer_or_invoice(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);
        $otherStaff = $this->user();

        $this->actingAs($otherStaff)
            ->post(route('invoices.store'), $this->invoicePayload($customer))
            ->assertNotFound();
        $this->get(route('invoices.show', $invoice))->assertForbidden();
        $this->get(route('invoices.pdf', $invoice))->assertForbidden();
    }

    public function test_issuing_assigns_unique_sequential_numbers_and_snapshots_company_details(): void
    {
        $staff = $this->user();
        $customer = $this->customer($staff);
        $profile = $this->profile();
        $this->actingAs($staff);

        foreach (['NKM/INV/0001', 'NKM/INV/0002'] as $expectedNumber) {
            $this->post(route('invoices.store'), $this->invoicePayload($customer))->assertRedirect();
            $invoice = Invoice::query()->latest('id')->firstOrFail();
            $this->post(route('invoices.issue', $invoice))->assertRedirect();
            $this->assertSame($expectedNumber, $invoice->fresh()->number);
            $this->assertSame($profile->name, $invoice->fresh()->company_snapshot['name']);
            $this->assertSame(CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION, $invoice->fresh()->company_snapshot['business_description']);
            $this->assertSame('issued', $invoice->fresh()->status);
        }
    }

    public function test_issued_invoice_cannot_be_edited_and_pdf_is_private_and_generated(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);

        $this->put(route('invoices.update', $invoice), $this->invoicePayload($customer))
            ->assertForbidden();
        $pdf = $this->actingAs($owner)->get(route('invoices.pdf', $invoice));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $otherStaff = $this->user();
        $this->actingAs($otherStaff)->get(route('invoices.pdf', $invoice))->assertForbidden();
    }

    public function test_correction_requires_admin_approval_and_replacement_gets_new_number(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);
        $this->post(route('invoices.change-requests.store', $invoice), [
            'type' => 'correction',
            'reason' => 'Alamat pelanggan perlu diperbaiki.',
        ])->assertRedirect();
        $this->assertSame('correction_pending', $invoice->fresh()->status);

        $admin = $this->user('admin');
        $changeRequest = $invoice->changeRequests()->firstOrFail();
        $this->actingAs($admin)->put(route('admin.change-requests.update', $changeRequest), [
            'decision' => 'approve',
            'decision_note' => 'Silakan perbaiki alamat sebelum diterbitkan.',
        ])->assertRedirect();

        $replacement = Invoice::query()->findOrFail($changeRequest->fresh()->replacement_draft_id);
        $this->assertSame('draft', $replacement->status);
        $this->assertSame($invoice->id, $replacement->replaces_invoice_id);
        $this->put(route('invoices.update', $replacement), $this->invoicePayload($customer, [
            'items' => [['description' => 'Jasa konsultasi', 'quantity' => '1', 'unit_price' => '90000']],
        ]))->assertRedirect();
        $this->post(route('invoices.issue', $replacement))->assertRedirect();

        $this->assertSame('NKM/INV/0002', $replacement->fresh()->number);
        $this->assertSame('replaced', $invoice->fresh()->status);
        $this->assertDatabaseHas('invoice_activities', ['invoice_id' => $invoice->id, 'event' => 'replaced']);
    }

    public function test_admin_approval_cancels_without_deleting_the_invoice_and_rejection_restores_status(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);
        $this->post(route('invoices.change-requests.store', $invoice), [
            'type' => 'cancellation',
            'reason' => 'Transaksi dibatalkan oleh pelanggan.',
        ])->assertRedirect();

        $admin = $this->user('admin');
        $changeRequest = $invoice->changeRequests()->firstOrFail();
        $this->actingAs($admin)->put(route('admin.change-requests.update', $changeRequest), [
            'decision' => 'approve',
            'decision_note' => 'Pembatalan disetujui.',
        ])->assertRedirect();

        $this->assertSame('cancelled', $invoice->fresh()->status);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'number' => 'NKM/INV/0001']);
        $this->assertDatabaseHas('invoice_activities', ['invoice_id' => $invoice->id, 'event' => 'cancellation_approved']);
    }

    public function test_admin_can_reject_change_request_and_restore_issued_status(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);
        $this->post(route('invoices.change-requests.store', $invoice), [
            'type' => 'correction',
            'reason' => 'Perlu dilakukan koreksi alamat pelanggan.',
        ])->assertRedirect();

        $changeRequest = $invoice->changeRequests()->firstOrFail();
        $this->actingAs($this->user('admin'))->put(route('admin.change-requests.update', $changeRequest), [
            'decision' => 'reject',
            'decision_note' => 'Dokumen pendukung belum diterima.',
        ])->assertRedirect();

        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('rejected', $changeRequest->fresh()->status);
    }

    public function test_staff_account_can_be_created_and_disabled_by_admin(): void
    {
        Notification::fake();
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Staf Baru',
            'email' => 'staf.baru@example.test',
        ])->assertRedirect();

        $staff = User::query()->where('email', 'staf.baru@example.test')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertTrue($staff->must_reset_password);
        Notification::assertSentTo($staff, ResetPassword::class);

        $this->put(route('admin.users.update', $staff), ['is_active' => '0'])->assertRedirect();
        $this->assertFalse($staff->fresh()->is_active);
    }
}
