<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceChangeReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.change-requests.index', [
            'requests' => InvoiceChangeRequest::query()
                ->with(['invoice.customer', 'requester'])
                ->where('status', 'pending')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function update(Request $request, InvoiceChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $changeRequest, $validated): void {
            $lockedRequest = InvoiceChangeRequest::query()->lockForUpdate()->findOrFail($changeRequest->id);
            abort_unless($lockedRequest->status === 'pending', 409, 'Permintaan ini sudah diputuskan.');
            $invoice = Invoice::query()->with('items')->lockForUpdate()->findOrFail($lockedRequest->invoice_id);
            $approved = $validated['decision'] === 'approve';
            $replacementDraft = null;

            if ($approved && $lockedRequest->type === 'correction') {
                $replacementDraft = Invoice::query()->create([
                    'created_by' => $invoice->created_by,
                    'customer_id' => $invoice->customer_id,
                    'template' => $invoice->template,
                    'document_language' => $invoice->document_language,
                    'invoice_category' => $invoice->invoice_category,
                    'replaces_invoice_id' => $invoice->id,
                    'issued_at' => $invoice->issued_at,
                    'due_at' => $invoice->due_at,
                    'purchase_order_number' => $invoice->purchase_order_number,
                    'payment_terms' => $invoice->payment_terms,
                    'notes' => $invoice->notes,
                    'subtotal' => $invoice->subtotal,
                    'total' => $invoice->total,
                    'discount_type' => $invoice->discount_type,
                    'discount_value' => $invoice->discount_value,
                    'discount_amount' => $invoice->discount_amount,
                    'tax_rate' => $invoice->tax_rate,
                    'tax_amount' => $invoice->tax_amount,
                    'customer_snapshot' => $invoice->customer_snapshot->getArrayCopy(),
                ]);
                $replacementDraft->items()->createMany($invoice->items->map(fn ($item): array => [
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                    'position' => $item->position,
                ])->all());
                $replacementDraft->activities()->create([
                    'actor_id' => $request->user()->id,
                    'event' => 'correction_draft_created',
                    'reason' => $lockedRequest->reason,
                    'details' => ['source_invoice_id' => $invoice->id],
                ]);
            }

            $lockedRequest->update([
                'status' => $approved ? 'approved' : 'rejected',
                'decided_by' => $request->user()->id,
                'decision_note' => $validated['decision_note'] ?? null,
                'decided_at' => now(),
                'replacement_draft_id' => $replacementDraft?->id,
            ]);

            if (! $approved) {
                $invoice->update(['status' => 'issued']);
            } elseif ($lockedRequest->type === 'cancellation') {
                $invoice->update(['status' => 'cancelled']);
            }

            $invoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => $lockedRequest->type.'_'.($approved ? 'approved' : 'rejected'),
                'reason' => $lockedRequest->reason,
                'details' => [
                    'change_request_id' => $lockedRequest->id,
                    'decision_note' => $validated['decision_note'] ?? null,
                    'replacement_draft_id' => $replacementDraft?->id,
                ],
            ]);
        });

        return back()->with('status', 'Keputusan permintaan invoice berhasil disimpan.');
    }
}
