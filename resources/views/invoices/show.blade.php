@extends('layouts.app')

@section('title', $invoice->number ?: 'Invoice belum diterbitkan')

@section('content')
    @php
        $company = $invoice->company_snapshot?->getArrayCopy() ?? [];
        $customer = $invoice->customer_snapshot?->getArrayCopy() ?? [];
        $companyLogo = ! empty($company['logo_path']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($company['logo_path'])
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($company['logo_path'])
            : asset('images/nkm-logo-mark.png');
        $templateName = in_array($invoice->template, ['classic', 'modern', 'minimal'], true) ? $invoice->template : 'classic';
        $documentLanguage = $invoice->document_language === 'en' ? 'en' : 'id';
        $documentLabels = trans('invoice.document', [], $documentLanguage);
        $invoiceCategory = $documentLabels['categories'][$invoice->invoice_category] ?? $documentLabels['categories']['general'];
        $formatAmount = fn (int $amount): string => $documentLanguage === 'en'
            ? 'IDR '.number_format($amount, 0, '.', ',')
            : 'Rp '.number_format($amount, 0, ',', '.');
        $formatDate = fn ($date): string => $documentLanguage === 'en' ? $date->format('F j, Y') : $date->format('d/m/Y');
        $formatQuantity = fn ($quantity): string => rtrim(rtrim(
            number_format((float) $quantity, 3, $documentLanguage === 'en' ? '.' : ',', $documentLanguage === 'en' ? ',' : '.'),
            '0',
        ), $documentLanguage === 'en' ? '.' : ',');
        $statusLabels = ['draft' => 'Belum diterbitkan', 'issued' => 'Diterbitkan', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'];
        $changeLabels = ['correction' => 'Koreksi', 'cancellation' => 'Pembatalan', 'pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $activityLabels = ['draft_created' => 'Invoice disimpan', 'draft_updated' => 'Invoice diperbarui', 'issued' => 'Invoice diterbitkan', 'payment_status_updated' => 'Status pembayaran diperbarui', 'correction_requested' => 'Permintaan koreksi dikirim', 'cancellation_requested' => 'Permintaan pembatalan dikirim', 'correction_approved' => 'Koreksi disetujui', 'cancellation_approved' => 'Pembatalan disetujui', 'correction_rejected' => 'Koreksi ditolak', 'cancellation_rejected' => 'Pembatalan ditolak', 'correction_draft_created' => 'Invoice pengganti dibuat', 'replaced' => 'Invoice digantikan'];
    @endphp
    <div class="page-heading compact-heading no-print">
        <div><p class="eyebrow">RINCIAN INVOICE</p><h1>{{ $invoice->number ?: 'Belum diterbitkan #'.$invoice->id }}</h1><p class="muted">Dibuat oleh {{ $invoice->creator->name }} · {{ $invoice->created_at->format('d/m/Y H:i') }}</p></div>
        <div class="heading-actions">
            <span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span>
            @can('update', $invoice)<a class="button button-secondary" href="{{ route('invoices.edit', $invoice) }}">Lanjutkan invoice</a>@endcan
            @if ($invoice->number)
                <a class="button button-secondary" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>
                <button class="button button-primary" type="button" data-print-invoice>Cetak</button>
            @endif
            @can('issue', $invoice)
                <form method="POST" action="{{ route('invoices.issue', $invoice) }}" onsubmit="return confirm('Terbitkan invoice ini? Setelah diterbitkan, isi invoice tidak dapat diedit.');">@csrf<button class="button button-primary" type="submit">Terbitkan invoice</button></form>
            @endcan
        </div>
    </div>
    @if ($invoice->status === 'draft')
        <div class="alert alert-warning draft-next-step no-print"><div><strong>Langkah berikutnya: periksa lalu terbitkan.</strong><p>Draft ini belum memiliki nomor resmi dan belum dikirim ke pelanggan. Pastikan nama, tanggal, dan total sudah benar. Setelah diterbitkan, isi invoice terkunci.</p></div>@can('issue', $invoice)<a class="button button-primary" href="#invoice-document">Periksa invoice</a>@endcan</div>
    @endif
    @if (in_array($invoice->status, ['correction_pending', 'cancellation_pending'], true))
        <div class="alert alert-warning no-print"><strong>Permintaan sedang ditinjau Admin.</strong> Invoice tidak dapat diubah selama proses ini.</div>
    @endif
    @if ($invoice->number)
        <section class="panel no-print">
            <p class="eyebrow">CATATAN PEMBAYARAN</p>
            <h2>Status pembayaran</h2>
            <p class="muted">Status ini diisi Admin dan tidak berubah otomatis berdasarkan tanggal jatuh tempo.</p>
            <form method="POST" action="{{ route('invoices.payment-status.update', $invoice) }}" class="stack-form">
                @csrf
                @method('PATCH')
                <label for="payment_status">Status atau keterangan pembayaran</label>
                <input id="payment_status" name="payment_status" type="text" maxlength="100" value="{{ old('payment_status', $invoice->payment_status) }}" placeholder="Contoh: Belum dibayar, Sebagian, Lunas, Terlambat">
                @error('payment_status')<span class="field-help" role="alert">{{ $message }}</span>@enderror
                <span class="field-help">Contoh: Belum dibayar, Dibayar sebagian, atau Lunas. Perubahan akan dicatat.</span>
                <div><span class="status">{{ $invoice->payment_status ?: 'Belum diatur' }}</span></div>
                <button class="button button-secondary" type="submit">Simpan keterangan</button>
            </form>
        </section>
    @endif
    <article id="invoice-document" class="invoice-paper invoice-document invoice-template-{{ $templateName }}" lang="{{ $documentLanguage }}">
        <div class="invoice-topline"><span>CV NADIA KARYA MANDIRI</span><span>{{ $documentLabels['commercial_title'] }}</span></div>
        <header class="invoice-head">
            <div class="seller-block">
                <img class="company-logo-screen" src="{{ $companyLogo }}" alt="Logo CV Nadia Karya Mandiri">
                <h2>{{ $company['name'] ?? 'Profil perusahaan belum disimpan' }}</h2>
                <p class="company-description">{{ ($company['business_description'] ?? null) ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION }}</p>
                <p>{{ $company['address'] ?? '' }}</p>
                @if (!empty($company['email']))<p>{{ $company['email'] }}</p>@endif
                @if (!empty($company['phone']))<p>{{ $company['phone'] }}</p>@endif
                @if (!empty($company['website']))<p>{{ $company['website'] }}</p>@endif
            </div>
            <div class="invoice-number-block"><span class="eyebrow">{{ $documentLabels['invoice_number'] }}</span><strong>{{ $invoice->number ?: 'DRAFT' }}</strong><span class="invoice-category-badge">{{ $invoiceCategory }}</span><span class="muted">{{ $documentLabels['issue_date'] }}: {{ $formatDate($invoice->issued_at) }}</span>@if ($invoice->due_at)<span class="muted">{{ $documentLabels['due_date'] }}: {{ $formatDate($invoice->due_at) }}</span>@endif</div>
        </header>
        <section class="bill-to"><span class="eyebrow">{{ $documentLabels['billed_to'] }}</span><h3>{{ $customer['name'] ?? $invoice->customer?->name ?? '—' }}</h3>@if (!empty($customer['address']))<p>{!! nl2br(e($customer['address'])) !!}</p>@endif @if (!empty($customer['email']))<p>{{ $customer['email'] }}</p>@endif @if (!empty($customer['phone']))<p>{{ $customer['phone'] }}</p>@endif</section>
        @if ($invoice->purchase_order_number)<p class="purchase-order-reference"><span class="eyebrow">{{ $documentLabels['purchase_order'] }}</span><strong>{{ $invoice->purchase_order_number }}</strong></p>@endif
        <div class="invoice-lines"><table>
            <thead><tr><th>{{ $documentLabels['description'] }}</th><th class="number-cell">{{ $documentLabels['quantity'] }}</th><th class="unit-cell">{{ $documentLabels['unit'] }}</th><th class="number-cell">{{ $documentLabels['unit_price'] }}</th><th class="number-cell">{{ $documentLabels['amount'] }}</th></tr></thead>
            <tbody>@foreach ($invoice->items as $item)
                <tr><td>{{ $item->description }}</td><td class="number-cell">{{ $formatQuantity($item->quantity) }}</td><td class="unit-cell">{{ $item->unit ?: '—' }}</td><td class="number-cell">{{ $formatAmount($item->unit_price) }}</td><td class="number-cell">{{ $formatAmount($item->line_total) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <div class="invoice-total"><div class="total-row"><span>{{ $documentLabels['subtotal'] }}</span><strong>{{ $formatAmount($invoice->subtotal) }}</strong></div><div class="total-row grand-total"><span>{{ $documentLabels['total'] }}</span><strong>{{ $formatAmount($invoice->total) }}</strong></div></div>
        @if ($invoice->payment_terms || !empty($company['payment_instructions']) || $invoice->notes)
            <section class="invoice-notes">
                @if ($invoice->payment_terms)<h4>{{ $documentLabels['payment_terms'] }}</h4><p>{!! nl2br(e($invoice->payment_terms)) !!}</p>@endif
                @if (!empty($company['payment_instructions']))<h4>{{ $documentLabels['payment_information'] }}</h4><p>{!! nl2br(e($company['payment_instructions'])) !!}</p>@endif
                @if ($invoice->notes)<h4>{{ $documentLabels['notes'] }}</h4><p>{!! nl2br(e($invoice->notes)) !!}</p>@endif
            </section>
        @endif
        <footer class="invoice-footer"><span>{{ $documentLabels['thank_you'] }}</span><span>{{ $invoice->number ?: 'Belum diterbitkan' }} · NKM</span></footer>
    </article>
    <script>
        document.querySelector('[data-print-invoice]')?.addEventListener('click', () => window.print());
    </script>
    @if ($invoice->status === 'issued' && (auth()->user()->isAdmin() || $invoice->created_by === auth()->id()))
        <section class="panel request-panel no-print">
            <div><p class="eyebrow">PERUBAHAN INVOICE</p><h2>Ajukan koreksi atau pembatalan</h2><p class="muted">Invoice yang diterbitkan tidak dapat diubah langsung. Admin meninjau permintaan dan mencatat hasilnya.</p></div>
            <form method="POST" action="{{ route('invoices.change-requests.store', $invoice) }}" class="stack-form">
                @csrf
                <label for="type">Perubahan yang diajukan</label><select id="type" name="type"><option value="correction">Koreksi (membuat invoice pengganti)</option><option value="cancellation">Pembatalan</option></select>
                <label for="reason">Alasan <span class="required">*</span></label><textarea id="reason" name="reason" rows="3" minlength="10" maxlength="2000" required>{{ old('reason') }}</textarea>
                <button class="button button-secondary" type="submit">Kirim permintaan ke Admin</button>
            </form>
        </section>
    @endif
    @if ($invoice->changeRequests->isNotEmpty())
        <section class="panel no-print"><h2>Riwayat permintaan</h2><div class="activity-list">
            @foreach ($invoice->changeRequests as $changeRequest)
                <div class="activity-row"><strong>{{ $changeLabels[$changeRequest->type] ?? $changeRequest->type }} · {{ $changeLabels[$changeRequest->status] ?? $changeRequest->status }}</strong><span>{{ $changeRequest->reason }}</span><small>Diajukan oleh {{ $changeRequest->requester->name }} · {{ $changeRequest->created_at->format('d/m/Y H:i') }}@if ($changeRequest->decider) · Diputuskan oleh {{ $changeRequest->decider->name }}@endif</small>
                    @if ($changeRequest->replacement_draft_id)<a class="text-link" href="{{ route('invoices.show', $changeRequest->replacement_draft_id) }}">Buka invoice pengganti</a>@endif
                </div>
            @endforeach
        </div></section>
    @endif
    <section class="panel no-print"><h2>Aktivitas invoice</h2><div class="activity-list">
        @foreach ($invoice->activities as $activity)
            <div class="activity-row"><strong>{{ $activityLabels[$activity->event] ?? str_replace('_', ' ', ucfirst($activity->event)) }}</strong><span>{{ $activity->reason ?: '' }}</span><small>{{ $activity->actor->name }} · {{ $activity->created_at->format('d/m/Y H:i') }}</small></div>
        @endforeach
    </div></section>
@endsection
