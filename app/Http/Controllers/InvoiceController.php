<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Invoice;
use App\Services\InvoiceCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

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
            'invoice' => new Invoice(['template' => 'classic', 'document_language' => 'id', 'invoice_category' => 'general', 'issued_at' => today(), 'due_at' => today()->addDays(14), 'payment_terms' => 'Pembayaran dalam 14 hari sejak tanggal invoice.']),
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
                'total' => $calculated['subtotal'],
                'customer_snapshot' => $this->customerSnapshot($validated),
            ]);

            $invoice->items()->createMany($calculated['items']);
            $invoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'draft_created',
                'details' => ['line_count' => count($calculated['items']), 'total' => $calculated['subtotal']],
            ]);

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft invoice berhasil disimpan.');
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $this->authorize('view', $invoice);
        $invoice->load(['items', 'customer', 'creator', 'issuer', 'activities.actor', 'changeRequests.requester', 'changeRequests.decider']);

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
                'total' => $calculated['subtotal'],
                'customer_snapshot' => $this->customerSnapshot($validated),
            ]);

            $lockedInvoice->items()->delete();
            $lockedInvoice->items()->createMany($calculated['items']);
            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'draft_updated',
                'details' => ['line_count' => count($calculated['items']), 'total' => $calculated['subtotal']],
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
            $number = 'NKM/INV/'.str_pad((string) $sequence->next_number, 4, '0', STR_PAD_LEFT);
            DB::table('invoice_sequences')->where('id', 1)->update([
                'next_number' => $sequence->next_number + 1,
                'updated_at' => now(),
            ]);

            $companySnapshot = $company->only(['name', 'business_description', 'address', 'email', 'phone', 'website', 'logo_path', 'payment_instructions']);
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
        $invoice->load('items');

        $company = $invoice->company_snapshot->getArrayCopy();
        $logoData = $this->logoData($company['logo_path'] ?? null);
        $templateName = in_array($invoice->template, ['classic', 'modern', 'minimal'], true) ? $invoice->template : 'classic';
        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'company', 'logoData', 'templateName'))
            ->setPaper('a4', 'portrait');
        $filename = preg_replace('/[^A-Za-z0-9-]/', '-', $invoice->number).'.pdf';

        return $request->query('inline') === '1' ? $pdf->stream($filename) : $pdf->download($filename);
    }

    public function updatePaymentStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $invoice, $validated): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($lockedInvoice->number && $lockedInvoice->status !== 'draft', 409, 'Status pembayaran hanya dapat dicatat pada invoice yang sudah diterbitkan.');

            $previousStatus = $lockedInvoice->payment_status;
            $paymentStatus = trim((string) ($validated['payment_status'] ?? ''));
            $paymentStatus = $paymentStatus === '' ? null : $paymentStatus;

            if ($previousStatus === $paymentStatus) {
                return;
            }

            $lockedInvoice->update(['payment_status' => $paymentStatus]);
            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => 'payment_status_updated',
                'reason' => 'Status pembayaran diubah dari "'.($previousStatus ?: 'Belum diatur').'" menjadi "'.($paymentStatus ?: 'Belum diatur').'".',
                'details' => [
                    'previous_status' => $previousStatus,
                    'payment_status' => $paymentStatus,
                ],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Status pembayaran berhasil disimpan.');
    }

    private function validatedInvoice(Request $request): array
    {
        return $request->validate([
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
