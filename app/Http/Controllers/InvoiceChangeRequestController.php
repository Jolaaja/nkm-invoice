<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceChangeRequestController extends Controller
{
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('requestChange', $invoice);
        $validated = $request->validate([
            'type' => ['required', Rule::in(['correction', 'cancellation'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $invoice, $validated): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($lockedInvoice->status === 'issued', 409, 'Hanya invoice terbit yang dapat dimintakan koreksi atau pembatalan.');
            abort_if($lockedInvoice->changeRequests()->where('status', 'pending')->exists(), 409, 'Masih ada permintaan yang menunggu keputusan Admin.');

            $changeRequest = $lockedInvoice->changeRequests()->create([
                'requested_by' => $request->user()->id,
                'type' => $validated['type'],
                'reason' => $validated['reason'],
            ]);
            $lockedInvoice->update([
                'status' => $validated['type'] === 'correction' ? 'correction_pending' : 'cancellation_pending',
            ]);

            $lockedInvoice->activities()->create([
                'actor_id' => $request->user()->id,
                'event' => $validated['type'].'_requested',
                'reason' => $validated['reason'],
                'details' => ['change_request_id' => $changeRequest->id],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Permintaan dicatat dan menunggu persetujuan Admin.');
    }
}
