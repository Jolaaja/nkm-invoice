<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceDeliveryMail;
use App\Models\CompanyProfile;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\InvoiceCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['draft', 'issued', 'correction_pending', 'cancellation_pending', 'cancelled', 'replaced'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));

        $invoices = Invoice::query()
            ->with(['customer', 'creator'])
            ->withSum('payments', 'amount')
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('created_by', $request->user()->id))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('number', 'like', '%'.$search.'%')
                    ->orWhere('customer_snapshot->name', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('name', 'like', '%'.$search.'%'));
            }))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($validated['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issued_at', '>=', $date))
            ->when($validated['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issued_at', '<=', $date))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    public function create(): View
    {
        return view('invoices.form', [
            'invoice' => new Invoice(['template' => 'classic', 'document_language' => 'id', 'invoice_category' => 'general', 'issued_at' => today(), 'due_at' => today()->addDays(14), 'payment_terms' => 'Contoh: Pembayaran dalam 14 hari sejak tanggal invoice.']),
            'company' => CompanyProfile::query()->first(),
        ]);
    }

    public function store(Request $request, InvoiceCalculator $calculator): RedirectResponse
    {
        $validated = $this->validatedInvoice($request);
        $calculated = $calculator->calculate($validated['items']);

        $invoice = DB::transaction(function () use ($request, $validated, $calculated): Invoice {
            $invoice = Invoice::query()->create([
                'created_by' => $request->user()->id,
                'customer_id' => null,
                'template' => $validated['template'],
                'document_language' => $validated['document_language'],
                'invoice_category' => $validated['invoice_category'],
                'issued_at' => $validated['issued_at'],
                'due_at' => $validated['due_at'] ?? null,
                'purchase_order_number' => $validated['purchase_order_number'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => 'none',
                'discount_value' => 0,
                'discount_amount' => 0,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => $calculated['total'],
                'customer_snapshot' => $this->customerSnapshot($validated),
            ]);

            $invoice->items()->createMany($calculated['items']);
            $invoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'draft_created',
                'details' => ['line_count' => count($calculated['items']), 'subtotal' => $calculated['subtotal'], 'total' => $calculated['total']],
            ]);

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft invoice berhasil disimpan.');
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $this->authorize('view', $invoice);
        $invoice->load([
            'items', 'customer', 'creator', 'issuer', 'activities.actor',
            'changeRequests.requester', 'changeRequests.decider', 'payments.recorder', 'reminders',
        ]);
        $invoice->loadSum('payments', 'amount');

        return view('invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice): View
    {
        $this->authorize('update', $invoice);
        $invoice->load('items');

        return view('invoices.form', [
            'invoice' => $invoice,
            'company' => CompanyProfile::query()->first(),
        ]);
    }

    public function update(Request $request, Invoice $invoice, InvoiceCalculator $calculator): RedirectResponse
    {
        $this->authorize('update', $invoice);
        $validated = $this->validatedInvoice($request);
        $calculated = $calculator->calculate($validated['items']);

        DB::transaction(function () use ($request, $invoice, $validated, $calculated): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($lockedInvoice->status === 'draft', 409, 'Invoice ini tidak lagi dapat diubah.');

            $lockedInvoice->update([
                'customer_id' => null,
                'template' => $validated['template'],
                'document_language' => $validated['document_language'],
                'invoice_category' => $validated['invoice_category'],
                'issued_at' => $validated['issued_at'],
                'due_at' => $validated['due_at'] ?? null,
                'purchase_order_number' => $validated['purchase_order_number'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => 'none',
                'discount_value' => 0,
                'discount_amount' => 0,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => $calculated['total'],
                'customer_snapshot' => $this->customerSnapshot($validated),
            ]);

            $lockedInvoice->items()->delete();
            $lockedInvoice->items()->createMany($calculated['items']);
            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'draft_updated',
                'details' => ['line_count' => count($calculated['items']), 'subtotal' => $calculated['subtotal'], 'total' => $calculated['total']],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft invoice berhasil diperbarui.');
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('issue', $invoice);
        $company = CompanyProfile::query()->first();
        abort_if(! $company, 422, 'Lengkapi profil perusahaan sebelum menerbitkan invoice.');

        DB::transaction(function () use ($request, $invoice, $company): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($lockedInvoice->status === 'draft', 409, 'Hanya draft yang dapat diterbitkan.');

            $sequence = DB::table('invoice_sequences')->where('id', 1)->lockForUpdate()->first();
            abort_if(! $sequence, 500, 'Penghitung nomor invoice belum tersedia.');
            $prefix = trim((string) ($company->invoice_number_prefix ?: 'NKM/INV'), '/');
            $padding = max(1, min(10, (int) ($company->invoice_number_padding ?: 4)));
            $number = $prefix.'/'.str_pad((string) $sequence->next_number, $padding, '0', STR_PAD_LEFT);
            DB::table('invoice_sequences')->where('id', 1)->update([
                'next_number' => $sequence->next_number + 1,
                'updated_at' => now(),
            ]);

            $companySnapshot = $company->only([
                'name', 'business_description', 'address', 'email', 'phone', 'website', 'logo_path',
                'payment_instructions', 'tax_id', 'business_registration_number', 'bank_name',
                'bank_account_number', 'bank_account_name',
            ]);
            $companySnapshot['business_description'] = $company->business_description ?: CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION;

            $lockedInvoice->update([
                'number' => $number,
                'status' => 'issued',
                'issued_by' => $request->user()->id,
                'company_snapshot' => $companySnapshot,
                'published_at' => now(),
            ]);

            if ($lockedInvoice->replaces_invoice_id) {
                $original = Invoice::query()->lockForUpdate()->findOrFail($lockedInvoice->replaces_invoice_id);
                $original->update(['status' => 'replaced']);
                $original->activities()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'replaced',
                    'reason' => 'Digantikan oleh invoice '.$number,
                    'details' => ['replacement_invoice_id' => $lockedInvoice->id],
                ]);
            }

            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'issued',
                'details' => ['number' => $number, 'total' => $lockedInvoice->total],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Invoice berhasil diterbitkan.');
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);
        abort_unless($invoice->number && $invoice->company_snapshot, 404);
        $pdf = $this->invoicePdf($invoice);
        $filename = $this->invoicePdfFilename($invoice);

        return $request->query('inline') === '1' ? $pdf->stream($filename) : $pdf->download($filename);
    }

    public function pdfPreview(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);
        abort_unless($invoice->status === 'draft', 404);

        return view('invoices.pdf-preview', compact('invoice'));
    }

    public function pdfPreviewFile(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);
        abort_unless($invoice->status === 'draft', 404);
        $company = CompanyProfile::query()->first();
        abort_if(! $company, 422, 'Lengkapi profil perusahaan sebelum membuat pratinjau PDF.');

        $companySnapshot = $company->only([
            'name', 'business_description', 'address', 'email', 'phone', 'website', 'logo_path',
            'payment_instructions', 'tax_id', 'business_registration_number', 'bank_name',
            'bank_account_number', 'bank_account_name',
        ]);
        $companySnapshot['business_description'] = $company->business_description ?: CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION;
        $invoice->setAttribute('number', 'PRATINJAU');

        return $this->invoicePdf($invoice, $companySnapshot)->stream('pratinjau-invoice-'.$invoice->id.'.pdf');
    }

    public function recordPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $invoice, $validated): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($lockedInvoice->status === 'issued', 409, 'Pembayaran hanya dapat dicatat pada invoice yang masih berstatus terbit.');

            $amount = (int) $validated['amount'];
            $balanceDue = $lockedInvoice->balanceDue();

            if ($amount > $balanceDue) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran tidak boleh melebihi sisa pembayaran sebesar Rp '.number_format($balanceDue, 0, ',', '.').'.',
                ]);
            }

            $newBalanceDue = $balanceDue - $amount;

            InvoicePayment::query()->create([
                'invoice_id' => $lockedInvoice->id,
                'recorded_by' => $request->user()->id,
                'amount' => $amount,
                'paid_at' => $validated['paid_at'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $lockedInvoice->update([
                'payment_status' => $newBalanceDue === 0 ? 'Lunas' : 'Dibayar sebagian',
            ]);
            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'payment_recorded',
                'details' => [
                    'amount' => $amount,
                    'paid_at' => $validated['paid_at'],
                    'balance_due' => $newBalanceDue,
                    'reference' => $validated['reference'] ?? null,
                ],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Pembayaran berhasil dicatat.');
    }

    public function sendEmail(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('view', $invoice);
        abort_unless($invoice->status === 'issued' && $invoice->number && $invoice->company_snapshot, 409, 'Hanya invoice terbit yang dapat dikirim.');

        $recipient = trim((string) data_get($invoice->customer_snapshot, 'email'));
        abort_if(! filter_var($recipient, FILTER_VALIDATE_EMAIL), 422, 'Alamat email pelanggan tidak tersedia atau tidak valid.');

        try {
            Mail::to($recipient)->send(new InvoiceDeliveryMail(
                invoice: $invoice,
                pdfContents: $this->invoicePdf($invoice)->output(),
                pdfFilename: $this->invoicePdfFilename($invoice),
            ));
        } catch (TransportExceptionInterface) {
            $invoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'email_delivery_failed',
                'reason' => 'Pengiriman invoice gagal; email dapat dicoba kembali.',
                'details' => ['recipient' => $recipient, 'failure_code' => 'mail_transport_failed'],
            ]);

            return back()->withErrors(['delivery' => 'Email invoice gagal dikirim. Periksa konfigurasi email dan coba lagi.']);
        }

        $invoice->activities()->create([
            'actor_id' => $request->user()->id,
            'event' => 'email_sent',
            'reason' => 'Invoice dikirim melalui email ke '.$recipient.'.',
            'details' => ['recipient' => $recipient],
        ]);

        return back()->with('status', 'Invoice dan PDF berhasil dikirim melalui email ke '.$recipient.'.');
    }

    private function validatedInvoice(Request $request): array
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:100'],
            'template' => ['required', Rule::in(['classic', 'modern', 'minimal'])],
            'document_language' => ['required', Rule::in(['id', 'en'])],
            'invoice_category' => ['required', Rule::in(['general', 'services', 'goods', 'project'])],
            'issued_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'purchase_order_number' => ['nullable', 'string', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        return $validated;
    }

    private function customerSnapshot(array $validated): array
    {
        return [
            'name' => $validated['customer_name'],
            'address' => $validated['customer_address'] ?? null,
            'email' => $validated['customer_email'] ?? null,
            'phone' => $validated['customer_phone'] ?? null,
        ];
    }

    private function invoicePdf(Invoice $invoice, ?array $companyOverride = null): DomPdfDocument
    {
        $companySnapshot = $companyOverride ?? $invoice->company_snapshot?->getArrayCopy();
        abort_unless($companySnapshot && ($invoice->number || $companyOverride), 404);
        $invoice->loadMissing('items');

        $company = $companySnapshot;
        $logoData = $this->logoData($company['logo_path'] ?? null);
        $templateName = in_array($invoice->template, ['classic', 'modern', 'minimal'], true) ? $invoice->template : 'classic';

        return Pdf::loadView('invoices.pdf', compact('invoice', 'company', 'logoData', 'templateName'))
            ->setPaper('a4', 'portrait');
    }

    private function invoicePdfFilename(Invoice $invoice): string
    {
        return preg_replace('/[^A-Za-z0-9-]/', '-', $invoice->number).'.pdf';
    }

    private function logoData(?string $path): string
    {
        if ($path && Storage::disk('public')->exists($path)) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                default => 'image/png',
            };
            $contents = Storage::disk('public')->get($path);
        } else {
            $defaultLogoPath = public_path('images/nkm-logo-mark.png');
            $contents = file_get_contents($defaultLogoPath);

            if ($contents === false) {
                throw new RuntimeException('Logo default NKM tidak dapat dibaca.');
            }

            $mime = 'image/png';
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
