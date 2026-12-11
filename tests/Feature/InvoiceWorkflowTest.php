<?php

namespace Tests\Feature;

use App\Mail\InvoiceDeliveryMail;
use App\Mail\InvoiceDueReminderMail;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin', array $attributes = []): User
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

    private function invoicePayload(?Customer $customer = null, array $overrides = []): array
    {
        return [
            'customer_name' => $customer?->name ?? 'PT Input Manual',
            'customer_email' => $customer?->email ?? 'billing@example.test',
            'customer_phone' => $customer?->phone ?? '021-5550101',
            'customer_address' => $customer?->address ?? 'Jakarta',
            'template' => 'classic',
            'document_language' => 'id',
            'invoice_category' => 'general',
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

    private function createIssuedInvoice(User $owner, Customer $customer, array $overrides = []): Invoice
    {
        $this->profile();
        $this->actingAs($owner)
            ->post(route('invoices.store'), $this->invoicePayload($customer, $overrides))
            ->assertRedirect();
        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $this->post(route('invoices.issue', $invoice))->assertRedirect();

        return $invoice->fresh();
    }

    public function test_guests_cannot_view_invoice_or_pdf(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);

        auth()->logout();
        $this->get(route('invoices.show', $invoice))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf', $invoice))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf-preview', $invoice))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf-preview.file', $invoice))->assertRedirect(route('login'));
    }

    public function test_inactive_accounts_cannot_log_in_and_are_logged_out_on_next_request(): void
    {
        $inactiveAdmin = $this->user('admin', ['is_active' => false]);

        $this->post(route('login.store'), ['email' => $inactiveAdmin->email, 'password' => 'TestPassword123!'])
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
        $this->get(route('login'))->assertOk()->assertSee('nkm-invoice-theme');
        $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), ['email' => 'limited@example.test', 'password' => 'incorrect'])
            ->assertStatus(429);
    }

    public function test_dashboard_highlights_open_due_invoices_and_recent_activity(): void
    {
        $admin = $this->user();
        $overdue = $this->createIssuedInvoice($admin, $this->customer($admin, ['name' => 'PT Invoice Terlambat']), [
            'due_at' => today()->subDays(3)->toDateString(),
        ]);
        $this->actingAs($admin)->post(route('invoices.payments.store', $overdue), [
            'amount' => 50000,
            'paid_at' => today()->subDay()->toDateString(),
        ])->assertRedirect();
        $upcoming = $this->createIssuedInvoice($admin, $this->customer($admin, ['name' => 'PT Invoice Segera Jatuh Tempo']), [
            'due_at' => today()->addDays(4)->toDateString(),
        ]);
        $dueInSevenDays = $this->createIssuedInvoice($admin, $this->customer($admin, ['name' => 'PT Invoice Jatuh Tempo Tujuh Hari']), [
            'due_at' => today()->addDays(7)->toDateString(),
        ]);
        $dueInEightDays = $this->createIssuedInvoice($admin, $this->customer($admin, ['name' => 'PT Invoice Jatuh Tempo Delapan Hari']), [
            'due_at' => today()->addDays(8)->toDateString(),
        ]);
        $paid = $this->createIssuedInvoice($admin, $this->customer($admin, ['name' => 'PT Invoice Lunas']), [
            'due_at' => today()->subDays(2)->toDateString(),
        ]);
        $this->actingAs($admin)->post(route('invoices.payments.store', $paid), [
            'amount' => $paid->total,
            'paid_at' => today()->toDateString(),
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing(
            [$overdue->id, $upcoming->id, $dueInSevenDays->id, $dueInEightDays->id],
            Invoice::query()->issuedWithBalanceDue()->pluck('id')->all(),
        );
        $this->assertSame(today()->addDays(7)->toDateString(), $dueInSevenDays->due_at->toDateString());
        $this->assertTrue(Invoice::query()
            ->issuedWithBalanceDue()
            ->whereKey($dueInSevenDays->id)
            ->whereDate('due_at', '>=', today()->toDateString())
            ->whereDate('due_at', '<=', today()->addDays(7)->toDateString())
            ->exists());

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lewat jatuh tempo')
            ->assertSee('Jatuh tempo 7 hari')
            ->assertSee('Perlu perhatian')
            ->assertSee('Aktivitas invoice')
            ->assertSee($overdue->number)
            ->assertSee($upcoming->number)
            ->assertSee($dueInSevenDays->number)
            ->assertSee('Pembayaran dicatat')
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('upcomingDueCount', 2)
            ->assertViewHas('overdueInvoices', fn (Collection $invoices): bool => $invoices->contains('id', $overdue->id))
            ->assertViewHas('overdueInvoices', fn (Collection $invoices): bool => ! $invoices->contains('id', $paid->id))
            ->assertViewHas('upcomingInvoices', fn (Collection $invoices): bool => $invoices->contains('id', $upcoming->id) && $invoices->contains('id', $dueInSevenDays->id))
            ->assertViewHas('upcomingInvoices', fn (Collection $invoices): bool => ! $invoices->contains('id', $dueInEightDays->id));
    }

    public function test_dashboard_shows_clear_empty_states_when_no_invoice_needs_attention(): void
    {
        $this->actingAs($this->user())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semua terkendali')
            ->assertSee('Belum ada aktivitas')
            ->assertViewHas('overdueCount', 0)
            ->assertViewHas('upcomingDueCount', 0);
    }

    public function test_stored_password_recovery_sends_a_token_without_disclosing_account_existence(): void
    {
        Notification::fake();
        $user = $this->user();
        $statusMessage = 'Jika email tersebut cocok dengan akun Admin yang aktif, tautan pemulihan telah dikirim. Periksa kotak masuk dan folder spam; tautan berlaku selama 60 menit. Demi keamanan, kami tidak mengungkap apakah alamat email terdaftar.';

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', $statusMessage);
        Notification::assertSentTo($user, ResetPassword::class);
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', $statusMessage);
    }

    public function test_password_recovery_pages_explain_the_steps_and_invalid_link_recovery(): void
    {
        $user = $this->user();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Tidak bisa masuk?')
            ->assertSee('Pulihkan kata sandi');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('LANGKAH 1 DARI 2')
            ->assertSee('Masukkan email akun Admin')
            ->assertSee('Buka tautan dari email NKM');

        $this->get(route('password.reset', ['token' => 'expired-token', 'email' => $user->email]))
            ->assertOk()
            ->assertSee('LANGKAH 2 DARI 2')
            ->assertSee('Minimal 12 karakter.')
            ->assertSee('Tautan kedaluwarsa? Minta tautan baru');

        $this->post(route('password.update'), [
            'token' => 'expired-token',
            'email' => $user->email,
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertSessionHasErrors([
            'email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan pemulihan baru untuk melanjutkan.',
        ]);
    }

    public function test_admin_can_change_password_after_verifying_the_current_password(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)->get(route('admin.password.edit'))
            ->assertOk()
            ->assertSee('Ubah kata sandi')
            ->assertSee('Kata sandi lama')
            ->assertSee('tidak memerlukan email');

        $this->put(route('admin.password.update'), [
            'current_password' => 'wrongpassword',
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertSessionHasErrors([
            'current_password' => 'Kata sandi lama tidak sesuai.',
        ]);
        $this->assertAuthenticatedAs($admin);

        $this->put(route('admin.password.update'), [
            'current_password' => 'TestPassword123!',
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertRedirect(route('admin.password.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'TestPassword123!',
        ])->assertSessionHasErrors('email');
        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'passphrasepanjang',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_only_admins_can_open_the_password_change_page(): void
    {
        $this->get(route('admin.password.edit'))->assertRedirect(route('login'));
        $staff = $this->user('staff');

        $this->actingAs($staff)->get(route('admin.password.edit'))->assertForbidden();
        $this->put(route('admin.password.update'), [
            'current_password' => 'TestPassword123!',
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertForbidden();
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

    public function test_admin_pages_render_and_account_management_is_removed(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Rincian barang atau jasa')
            ->assertSee('PRATINJAU LANGSUNG')
            ->assertSee('preview-total')
            ->assertSee('editor-tab-preview')
            ->assertSee('NKM Klasik')
            ->assertSee('Modern')
            ->assertSee('Sederhana')
            ->assertSee('Bahasa invoice')
            ->assertSee('Jenis invoice')
            ->assertSee('Semua pilihan tetap berupa invoice komersial.')
            ->assertSee('Cetak / Unduh PDF')
            ->assertSee('topbar-actions')
            ->assertSee('form="invoice-editor-form"', false)
            ->assertSee('Headers and footers')
            ->assertSee('data-theme-toggle', false)
            ->assertSee('nkm-invoice-theme')
            ->assertSee('name="customer_name"', false)
            ->assertDontSee('name="customer_id"', false)
            ->assertDontSee('Kelola pelanggan')
            ->assertDontSee('Akun staf');
        $this->get('/customers')->assertNotFound();

        $this->get(route('admin.company.edit'))->assertOk()->assertSee('Profil perusahaan')->assertSee(CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION);
        $this->get('/admin/users')->assertNotFound();
        $this->get(route('admin.change-requests.index'))->assertOk()->assertSee('Tidak ada permintaan baru');
    }

    public function test_draft_is_saved_with_server_calculated_totals_and_can_be_edited(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $payload = $this->invoicePayload($customer, ['total' => 1, 'subtotal' => 1]);

        $this->actingAs($admin)->post(route('invoices.store'), $payload)
            ->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('draft', $invoice->status);
        $this->assertNull($invoice->number);
        $this->assertNull($invoice->customer_id);
        $this->assertSame('PT Contoh Pelanggan', $invoice->customer_snapshot['name']);
        $this->assertSame(175000, $invoice->total);
        $this->assertSame(150000, $invoice->items()->firstOrFail()->line_total);

        $payload['items'][0]['unit_price'] = '200000';
        $this->put(route('invoices.update', $invoice), $payload)->assertRedirect();
        $this->assertSame(325000, $invoice->fresh()->total);
        $this->assertDatabaseHas('invoice_activities', ['invoice_id' => $invoice->id, 'event' => 'draft_updated']);
    }

    public function test_invoice_customer_details_are_manual_per_invoice_and_searchable(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->post(route('invoices.store'), $this->invoicePayload(null, [
            'customer_email' => 'alamat-email-tidak-valid',
        ]))->assertSessionHasErrors('customer_email');

        $this->actingAs($admin)->post(route('invoices.store'), $this->invoicePayload(null, [
            'customer_name' => 'Tambang Contoh Nusantara',
            'customer_email' => 'finance@tambang.example',
            'customer_phone' => '08123456789',
            'customer_address' => 'Jalan Operasional 10, Kalimantan',
        ]))->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertDatabaseCount('customers', 0);
        $this->assertNull($invoice->customer_id);
        $this->assertSame([
            'name' => 'Tambang Contoh Nusantara',
            'address' => 'Jalan Operasional 10, Kalimantan',
            'email' => 'finance@tambang.example',
            'phone' => '08123456789',
        ], $invoice->customer_snapshot->getArrayCopy());

        $this->get(route('invoices.index', ['q' => 'Tambang Contoh']))
            ->assertOk()
            ->assertSee('Tambang Contoh Nusantara');
        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('finance@tambang.example')
            ->assertSee('Jalan Operasional 10, Kalimantan');
    }

    public function test_manual_reference_and_item_units_are_saved_displayed_and_prefilled_for_editing(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $this->profile();
        $this->actingAs($admin)->post(route('invoices.store'), $this->invoicePayload($customer, [
            'purchase_order_number' => 'PO-OPS-2026-001',
            'items' => [
                ['description' => 'Pengangkutan material', 'quantity' => '2.5', 'unit' => 'rit', 'unit_price' => '100000'],
                ['description' => 'Jasa pendukung', 'quantity' => '1', 'unit_price' => '50000'],
            ],
        ]))->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('PO-OPS-2026-001', $invoice->purchase_order_number);
        $this->assertNull($invoice->customer_id);
        $this->assertSame($customer->name, $invoice->customer_snapshot['name']);
        $this->assertSame(['rit', null], $invoice->items()->orderBy('position')->pluck('unit')->all());

        $this->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('Referensi tambahan (opsional)')
            ->assertSee('type="text"', false)
            ->assertSee('Ketik nomor kontrak atau keterangan lain jika diperlukan.')
            ->assertSee('PO-OPS-2026-001')
            ->assertSee('value="rit"', false);
        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('PO-OPS-2026-001')
            ->assertSee('REFERENSI')
            ->assertSee('Satuan')
            ->assertSee('rit');

        $this->post(route('invoices.issue', $invoice))->assertRedirect();
        $invoice = $invoice->fresh(['items']);
        $pdfHtml = view('invoices.pdf', [
            'invoice' => $invoice,
            'company' => $invoice->company_snapshot->getArrayCopy(),
            'logoData' => '',
            'templateName' => $invoice->template,
        ])->render();
        $this->assertStringContainsString('PO-OPS-2026-001', $pdfHtml);
        $this->assertStringContainsString($customer->name, $pdfHtml);
        $this->assertStringContainsString('rit', $pdfHtml);
        $this->get(route('invoices.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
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

        $admin = $this->user();
        $customer = $this->customer($admin);
        $this->actingAs($admin);
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['issued_at' => '2026-12-09']))->assertRedirect();
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['issued_at' => '2026-12-10']))->assertRedirect();

        $this->get(route('invoices.index', ['from' => '2026-12-10', 'to' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Belum diterbitkan #2')
            ->assertDontSee('Belum diterbitkan #1')
            ->assertSee('invoice-mobile-list');
    }

    public function test_invoice_template_is_validated_saved_and_used_by_invoice_and_pdf_views(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $this->profile();
        $this->actingAs($admin);

        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['template' => 'unlisted']))
            ->assertSessionHasErrors('template');
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['document_language' => 'fr']))
            ->assertSessionHasErrors('document_language');
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['invoice_category' => 'receipt']))
            ->assertSessionHasErrors('invoice_category');
        $this->post(route('invoices.store'), $this->invoicePayload($customer, ['template' => 'modern', 'document_language' => 'en', 'invoice_category' => 'services']))
            ->assertRedirect();

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('modern', $invoice->template);
        $this->assertSame('en', $invoice->document_language);
        $this->assertSame('services', $invoice->invoice_category);
        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('invoice-template-modern', false)
            ->assertSee('COMMERCIAL INVOICE')
            ->assertSee('BILL TO')
            ->assertSee('Services')
            ->assertDontSee('Total due')
            ->assertDontSee('DITAGIHKAN KEPADA')
            ->assertSee('IDR 175,000');
        $this->post(route('invoices.issue', $invoice))->assertRedirect();
        $invoice = $invoice->fresh(['items']);
        $pdfHtml = view('invoices.pdf', [
            'invoice' => $invoice,
            'company' => $invoice->company_snapshot->getArrayCopy(),
            'logoData' => '',
            'templateName' => $invoice->template,
        ])->render();
        $this->assertStringContainsString('COMMERCIAL INVOICE', $pdfHtml);
        $this->assertStringContainsString('Services', $pdfHtml);
        $this->assertStringContainsString('IDR 175,000', $pdfHtml);
        $this->get(route('invoices.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_access_invoices_created_by_another_admin(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer);
        $otherAdmin = $this->user();

        $this->actingAs($otherAdmin)->get(route('invoices.show', $invoice))->assertOk();
        $this->get(route('invoices.pdf', $invoice))->assertOk();
    }

    public function test_issuing_assigns_unique_sequential_numbers_and_snapshots_company_details(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $profile = $this->profile();
        $this->actingAs($admin);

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

    public function test_admin_can_configure_invoice_number_format_without_changing_existing_numbers(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $this->profile();
        $this->actingAs($admin)->put(route('admin.company.update'), [
            'name' => 'CV Nadia Karya Mandiri',
            'business_description' => CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION,
            'address' => 'Jakarta, Indonesia',
            'invoice_number_prefix' => 'NKM-OPS',
            'invoice_number_padding' => 3,
        ])->assertRedirect();

        $this->post(route('invoices.store'), $this->invoicePayload($customer))->assertRedirect();
        $invoice = Invoice::query()->latest('id')->firstOrFail();
        $this->post(route('invoices.issue', $invoice))->assertRedirect();
        $this->assertSame('NKM-OPS/001', $invoice->fresh()->number);

        CompanyProfile::query()->firstOrFail()->update([
            'invoice_number_prefix' => 'NKM-NEW',
            'invoice_number_padding' => 6,
        ]);
        $this->assertSame('NKM-OPS/001', $invoice->fresh()->number);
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
        $this->assertStringStartsWith('attachment;', $pdf->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Cetak')->assertSee('Unduh PDF');
        $this->get(route('invoices.pdf', ['invoice' => $invoice, 'inline' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=NKM-INV-0001.pdf');

        $otherAdmin = $this->user();
        $this->actingAs($otherAdmin)->get(route('invoices.pdf', $invoice))->assertOk();
    }

    public function test_admin_can_record_partial_and_full_payments_with_auditable_balances(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $invoice = $this->createIssuedInvoice($admin, $customer, [
            'issued_at' => today()->subDays(14)->toDateString(),
            'due_at' => today()->addDays(14)->toDateString(),
        ]);

        $this->assertNull($invoice->payment_status);
        $this->actingAs($admin)->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Sisa pembayaran')
            ->assertSee('Total invoice')
            ->assertSee('Total dibayar')
            ->assertSee('class="payment-summary-grid"', false)
            ->assertSee('Rp 175.000')
            ->assertSee('Rp 0')
            ->assertSee('Catat pembayaran');

        $this->post(route('invoices.payments.store', $invoice), [
            'amount' => 50000,
            'paid_at' => today()->toDateString(),
            'reference' => 'TRF-001',
            'notes' => 'Pembayaran tahap pertama',
        ])->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('Dibayar sebagian', $invoice->payment_status);
        $this->assertSame(50000, $invoice->totalPaid());
        $this->assertSame(125000, $invoice->balanceDue());
        $this->assertSame('issued', $invoice->status);
        $this->assertSame('NKM/INV/0001', $invoice->number);
        $this->assertSame(175000, $invoice->total);
        $this->assertDatabaseHas('invoice_activities', [
            'invoice_id' => $invoice->id,
            'actor_id' => $admin->id,
            'event' => 'payment_recorded',
        ]);
        $this->assertDatabaseHas('invoice_payments', [
            'invoice_id' => $invoice->id,
            'recorded_by' => $admin->id,
            'amount' => 50000,
            'reference' => 'TRF-001',
        ]);
        $this->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('invoice-mobile-payment', false)
            ->assertSee('Dibayar sebagian')
            ->assertSee('Sisa pembayaran')
            ->assertSee('Rp 125.000');
        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Riwayat pembayaran dan pengiriman')
            ->assertSee('class="payment-delivery-timeline"', false)
            ->assertSee('Pembayaran diterima')
            ->assertSee('Rp 50.000')
            ->assertSee('Referensi: TRF-001')
            ->assertSee('Tercatat');

        $this->post(route('invoices.payments.store', $invoice), [
            'amount' => 125000,
            'paid_at' => today()->toDateString(),
        ])->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame('Lunas', $invoice->fresh()->payment_status);
        $this->assertSame(0, $invoice->fresh()->balanceDue());
        $this->get(route('invoices.index'))->assertOk()->assertSee('Lunas');
    }

    public function test_payment_entry_is_admin_only_rejects_drafts_and_prevents_overpayment(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $invoice = $this->createIssuedInvoice($admin, $customer);
        $staff = $this->user('staff');
        $this->post(route('invoices.store'), $this->invoicePayload($customer))->assertRedirect();
        $draft = Invoice::query()->latest('id')->firstOrFail();

        $this->actingAs($staff)
            ->post(route('invoices.payments.store', $invoice), [
                'amount' => 1,
                'paid_at' => today()->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('invoices.payments.store', $draft), [
                'amount' => 1,
                'paid_at' => today()->toDateString(),
            ])
            ->assertStatus(409);

        $this->post(route('invoices.payments.store', $invoice), [
            'amount' => $invoice->total + 1,
            'paid_at' => today()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->post(route('invoices.payments.store', $invoice), [
            'amount' => 1000,
            'paid_at' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('paid_at');

        $this->assertDatabaseCount('invoice_payments', 0);
    }

    public function test_admin_can_resend_invoice_email_and_each_successful_recipient_is_recorded(): void
    {
        Mail::fake();
        $admin = $this->user();
        $customer = $this->customer($admin);
        $invoice = $this->createIssuedInvoice($admin, $customer);
        $this->actingAs($admin);

        $this->post(route('invoices.email', $invoice))->assertRedirect();
        $this->post(route('invoices.email', $invoice))->assertRedirect();

        Mail::assertSent(InvoiceDeliveryMail::class, fn (InvoiceDeliveryMail $mail): bool => $mail->invoice->is($invoice)
            && $mail->pdfFilename === 'NKM-INV-0001.pdf'
            && $mail->hasTo('billing@example.test'));
        $this->assertCount(2, Mail::sent(InvoiceDeliveryMail::class));
        $this->assertSame(
            ['billing@example.test', 'billing@example.test'],
            $invoice->activities()->where('event', 'email_sent')->latest('id')->get()->pluck('details')->pluck('recipient')->all(),
        );
        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Riwayat pembayaran dan pengiriman')
            ->assertSee('Invoice dikirim melalui email')
            ->assertSee('Terkirim')
            ->assertSee('billing@example.test');
    }

    public function test_draft_pdf_preview_is_private_and_does_not_issue_the_invoice(): void
    {
        $admin = $this->user();
        $customer = $this->customer($admin);
        $company = $this->profile();
        $this->actingAs($admin)->post(route('invoices.store'), $this->invoicePayload($customer))->assertRedirect();
        $invoice = Invoice::query()->latest('id')->firstOrFail();

        $previewPage = $this->get(route('invoices.pdf-preview', $invoice));
        $previewPage->assertOk()
            ->assertSee('Kembali ke detail invoice')
            ->assertSee('Invoice belum diterbitkan')
            ->assertSee('Draft — belum resmi.')
            ->assertSee(route('invoices.pdf-preview.file', $invoice));

        $response = $this->get(route('invoices.pdf-preview.file', $invoice));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $invoice->load('items')->setAttribute('number', 'PRATINJAU');
        $previewHtml = view('invoices.pdf', [
            'invoice' => $invoice,
            'company' => $company->only([
                'name', 'business_description', 'address', 'email', 'phone', 'website', 'logo_path',
                'payment_instructions', 'tax_id', 'business_registration_number', 'bank_name',
                'bank_account_number', 'bank_account_name',
            ]),
            'logoData' => '',
            'templateName' => $invoice->template,
        ])->render();
        $this->assertStringContainsString('PRATINJAU DRAFT · BELUM DITERBITKAN', $previewHtml);
        $this->assertStringContainsString('PRATINJAU', $previewHtml);
        $this->assertSame('draft', $invoice->fresh()->status);
        $this->assertNull($invoice->fresh()->number);

        $this->get(route('invoices.pdf-preview', $this->createIssuedInvoice($admin, $customer)))->assertNotFound();

        $staff = $this->user('staff');
        $this->actingAs($staff)->get(route('invoices.pdf-preview', $invoice))->assertForbidden();
        $this->get(route('invoices.pdf-preview.file', $invoice))->assertForbidden();
    }

    public function test_due_reminders_are_sent_once_only_to_customers_with_an_outstanding_balance(): void
    {
        Mail::fake();
        $admin = $this->user();
        $customer = $this->customer($admin);
        $today = today();
        $threeDaysAhead = $this->createIssuedInvoice($admin, $customer, [
            'issued_at' => $today->copy()->subDays(14)->toDateString(),
            'due_at' => $today->copy()->addDays(3)->toDateString(),
        ]);
        $dueToday = $this->createIssuedInvoice($admin, $customer, [
            'issued_at' => $today->copy()->subDays(14)->toDateString(),
            'due_at' => $today->toDateString(),
        ]);
        $paid = $this->createIssuedInvoice($admin, $customer, [
            'issued_at' => $today->copy()->subDays(14)->toDateString(),
            'due_at' => $today->copy()->addDays(3)->toDateString(),
        ]);
        $this->actingAs($admin)->post(route('invoices.payments.store', $threeDaysAhead), [
            'amount' => 50000,
            'paid_at' => $today->toDateString(),
        ])->assertRedirect();
        $this->post(route('invoices.payments.store', $paid), [
            'amount' => $paid->total,
            'paid_at' => $today->toDateString(),
        ])->assertRedirect();

        $this->artisan('app:send-invoice-due-reminders')->assertExitCode(0);
        $this->artisan('app:send-invoice-due-reminders')->assertExitCode(0);

        Mail::assertSent(InvoiceDueReminderMail::class, fn (InvoiceDueReminderMail $mail): bool => $mail->invoice->is($threeDaysAhead)
            && $mail->reminderType === 'three_days_before'
            && $mail->balanceDue === 125000
            && str_contains($mail->render(), 'Rp 125.000'));
        Mail::assertSent(InvoiceDueReminderMail::class, fn (InvoiceDueReminderMail $mail): bool => $mail->invoice->is($dueToday)
            && $mail->reminderType === 'due_today');
        $this->assertCount(2, Mail::sent(InvoiceDueReminderMail::class));
        $this->assertDatabaseCount('invoice_reminders', 2);
        $this->assertDatabaseHas('invoice_reminders', [
            'invoice_id' => $threeDaysAhead->id,
            'recipient' => 'billing@example.test',
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('invoice_reminders', ['invoice_id' => $paid->id]);
        $this->get(route('invoices.show', $dueToday))
            ->assertOk()
            ->assertSee('Pengingat saat jatuh tempo')
            ->assertSee('Penerima: billing@example.test')
            ->assertSee('Terkirim');
    }

    public function test_correction_requires_admin_approval_and_replacement_gets_new_number(): void
    {
        $owner = $this->user();
        $customer = $this->customer($owner);
        $invoice = $this->createIssuedInvoice($owner, $customer, [
            'template' => 'modern',
            'document_language' => 'en',
            'invoice_category' => 'project',
            'purchase_order_number' => 'PO-OPS-2026-002',
            'items' => [['description' => 'Jasa konsultasi', 'quantity' => '1', 'unit' => 'jam', 'unit_price' => '100000']],
        ]);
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
        $this->assertSame('modern', $replacement->template);
        $this->assertSame('en', $replacement->document_language);
        $this->assertSame('project', $replacement->invoice_category);
        $this->assertSame('PO-OPS-2026-002', $replacement->purchase_order_number);
        $this->assertSame('jam', $replacement->items()->firstOrFail()->unit);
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

    public function test_legacy_staff_cannot_log_in_access_the_app_or_reset_password(): void
    {
        Notification::fake();
        $legacyStaff = $this->user('staff');

        $this->post(route('login.store'), ['email' => $legacyStaff->email, 'password' => 'TestPassword123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('password.email'), ['email' => $legacyStaff->email])->assertSessionHas('status');
        Notification::assertNothingSent();

        $token = Password::broker()->createToken($legacyStaff);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $legacyStaff->email,
            'password' => 'passphrasepanjang',
            'password_confirmation' => 'passphrasepanjang',
        ])->assertSessionHasErrors('email');

        $this->actingAs($legacyStaff)->get(route('dashboard'))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $legacyStaff->id, 'role' => 'staff']);
    }
}
