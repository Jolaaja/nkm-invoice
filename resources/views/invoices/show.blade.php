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
        $formatRate = fn ($rate): string => rtrim(rtrim(number_format((float) $rate, 2, $documentLanguage === 'en' ? '.' : ',', $documentLanguage === 'en' ? ',' : '.'), '0'), $documentLanguage === 'en' ? '.' : ',');
        $formatDate = fn ($date): string => $documentLanguage === 'en' ? $date->format('F j, Y') : $date->format('d/m/Y');
        $formatQuantity = fn ($quantity): string => rtrim(rtrim(
            number_format((float) $quantity, 3, $documentLanguage === 'en' ? '.' : ',', $documentLanguage === 'en' ? ',' : '.'),
            '0',
        ), $documentLanguage === 'en' ? '.' : ',');
        $statusLabels = ['draft' => 'Belum diterbitkan', 'issued' => 'Diterbitkan', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'];
        $changeLabels = ['correction' => 'Koreksi', 'cancellation' => 'Pembatalan', 'pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $paymentStateLabels = ['unpaid' => 'Belum dibayar', 'partially_paid' => 'Dibayar sebagian', 'paid' => 'Lunas'];
        $activityLabels = ['draft_created' => 'Invoice disimpan', 'draft_updated' => 'Invoice diperbarui', 'issued' => 'Invoice diterbitkan', 'email_sent' => 'Invoice dikirim melalui email', 'email_delivery_failed' => 'Pengiriman invoice gagal', 'payment_recorded' => 'Pembayaran dicatat', 'correction_requested' => 'Permintaan koreksi dikirim', 'cancellation_requested' => 'Permintaan pembatalan dikirim', 'correction_approved' => 'Koreksi disetujui', 'cancellation_approved' => 'Pembatalan disetujui', 'correction_rejected' => 'Koreksi ditolak', 'cancellation_rejected' => 'Pembatalan ditolak', 'correction_draft_created' => 'Invoice pengganti dibuat', 'replaced' => 'Invoice digantikan'];
        $whatsAppPhone = preg_replace('/\D+/', '', (string) ($customer['phone'] ?? $invoice->customer?->phone ?? ''));
        if (str_starts_with($whatsAppPhone, '0062')) {
            $whatsAppPhone = substr($whatsAppPhone, 2);
        } elseif (str_starts_with($whatsAppPhone, '620')) {
            $whatsAppPhone = '62'.substr($whatsAppPhone, 3);
        } elseif (str_starts_with($whatsAppPhone, '0')) {
            $whatsAppPhone = '62'.substr($whatsAppPhone, 1);
        } elseif (str_starts_with($whatsAppPhone, '8')) {
            $whatsAppPhone = '62'.$whatsAppPhone;
        }
        if (strlen($whatsAppPhone) < 8 || strlen($whatsAppPhone) > 15) {
            $whatsAppPhone = '';
        }
        $whatsAppMessage = $documentLanguage === 'en'
            ? 'Hello, please see invoice '.$invoice->number.' for '.$formatAmount($invoice->total).($invoice->due_at ? ', due '.$formatDate($invoice->due_at) : '').'. I will attach the invoice PDF here.'
            : 'Halo, silakan periksa invoice '.$invoice->number.' sebesar '.$formatAmount($invoice->total).($invoice->due_at ? ', jatuh tempo '.$formatDate($invoice->due_at) : '').'. PDF invoice akan saya lampirkan di sini.';
        $whatsAppUrl = $whatsAppPhone ? 'https://wa.me/'.$whatsAppPhone.'?text='.rawurlencode($whatsAppMessage) : null;
        $isPastDue = $invoice->isPastDue();
        $paymentState = $invoice->paymentState();
        $totalPaid = $invoice->totalPaid();
        $balanceDue = $invoice->balanceDue();
        $paymentDeliveryEvents = ['payment_recorded', 'email_sent', 'email_delivery_failed'];
        $paymentDeliveryTimeline = $invoice->payments->map(fn ($payment): array => [
            'sort_at' => $payment->created_at,
            'title' => 'Pembayaran diterima',
            'kind' => 'payment',
            'status' => 'Tercatat',
            'status_class' => 'success',
            'date' => 'Dibayar '.$payment->paid_at->format('d/m/Y').' · dicatat '.$payment->created_at->format('d/m/Y H:i'),
            'detail' => 'Dicatat oleh '.($payment->recorder?->name ?? '—'),
            'amount' => $formatAmount($payment->amount),
            'reference' => $payment->reference,
            'notes' => $payment->notes,
        ]);
        $paymentDeliveryTimeline = $paymentDeliveryTimeline->concat(
            $invoice->activities
                ->whereIn('event', ['email_sent', 'email_delivery_failed'])
                ->map(fn ($activity): array => [
                    'sort_at' => $activity->created_at,
                    'title' => $activity->event === 'email_sent' ? 'Invoice dikirim melalui email' : 'Pengiriman invoice gagal',
                    'kind' => 'delivery',
                    'status' => $activity->event === 'email_sent' ? 'Terkirim' : 'Gagal',
                    'status_class' => $activity->event === 'email_sent' ? 'success' : 'failed',
                    'date' => $activity->created_at->format('d/m/Y H:i'),
                    'detail' => 'Penerima: '.($activity->details['recipient'] ?? 'Email tidak tersedia'),
                    'amount' => null,
                    'reference' => null,
                    'notes' => null,
                ]),
        );
        $paymentDeliveryTimeline = $paymentDeliveryTimeline->concat(
            $invoice->reminders->map(function ($reminder): array {
                $statusLabels = ['sent' => 'Terkirim', 'failed' => 'Gagal', 'pending' => 'Menunggu'];
                $reminderDate = $reminder->sent_at ?? $reminder->updated_at;

                return [
                    'sort_at' => $reminderDate,
                    'title' => $reminder->reminder_type === 'due_today'
                        ? 'Pengingat saat jatuh tempo'
                        : 'Pengingat 3 hari sebelum jatuh tempo',
                    'kind' => 'reminder',
                    'status' => $statusLabels[$reminder->status] ?? ucfirst($reminder->status),
                    'status_class' => $reminder->status === 'sent' ? 'success' : ($reminder->status === 'failed' ? 'failed' : 'pending'),
                    'date' => $reminder->status === 'pending'
                        ? 'Dijadwalkan untuk '.$reminder->sent_for->format('d/m/Y')
                        : $reminderDate->format('d/m/Y H:i'),
                    'detail' => 'Penerima: '.$reminder->recipient,
                    'amount' => null,
                    'reference' => null,
                    'notes' => null,
                ];
            }),
        )->sortByDesc('sort_at')->values();
        $invoiceActivities = $invoice->activities
            ->reject(fn ($activity): bool => in_array($activity->event, $paymentDeliveryEvents, true));
    @endphp
    <div class="page-heading compact-heading no-print">
        <div><p class="eyebrow">RINCIAN INVOICE</p><h1>{{ $invoice->number ?: 'Belum diterbitkan #'.$invoice->id }}</h1><p class="muted">Dibuat oleh {{ $invoice->creator->name }} · {{ $invoice->created_at->format('d/m/Y H:i') }}</p></div>
        <div class="heading-actions">
            <span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span>
            @can('update', $invoice)<a class="button button-secondary" href="{{ route('invoices.edit', $invoice) }}">Lanjutkan invoice</a>@endcan
            @if ($invoice->status === 'draft')
                <a class="button button-secondary" href="{{ route('invoices.pdf-preview', $invoice) }}" target="_blank" rel="noopener noreferrer">Pratinjau PDF</a>
            @endif
            @if ($invoice->number)
                <a class="button button-secondary" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>
                <button class="button button-primary" type="button" data-print-invoice>Cetak</button>
            @endif
            @if ($invoice->status === 'issued' && ! empty($customer['email']))
                <form method="POST" action="{{ route('invoices.email', $invoice) }}" onsubmit="return confirm('Kirim invoice dan PDF ke alamat email yang ditampilkan?');">@csrf<span class="field-help">Tujuan: <strong>{{ $customer['email'] }}</strong></span><button class="button button-primary" type="submit">Kirim email + PDF</button></form>
            @endif
            @if ($invoice->status === 'issued' && $whatsAppUrl)
                <a class="button button-secondary" href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer">Siapkan WhatsApp</a>
            @endif
            @can('issue', $invoice)
                <form method="POST" action="{{ route('invoices.issue', $invoice) }}" onsubmit="return confirm('Terbitkan invoice ini? Setelah diterbitkan, isi invoice tidak dapat diedit.');">@csrf<button class="button button-primary" type="submit">Terbitkan invoice</button></form>
            @endcan
        </div>
    </div>
    @if ($invoice->status === 'draft')
        <div class="alert alert-warning draft-next-step no-print"><div><strong>Langkah berikutnya: periksa lalu terbitkan.</strong><p>Draft ini belum memiliki nomor resmi dan belum dikirim ke pelanggan. Pastikan nama, tanggal, dan total sudah benar. Setelah diterbitkan, isi invoice terkunci.</p></div>@can('issue', $invoice)<a class="button button-primary" href="{{ route('invoices.pdf-preview', $invoice) }}" target="_blank" rel="noopener noreferrer">Periksa PDF</a>@endcan</div>
    @endif
    @if (in_array($invoice->status, ['correction_pending', 'cancellation_pending'], true))
        <div class="alert alert-warning no-print"><strong>Permintaan sedang ditinjau Admin.</strong> Invoice tidak dapat diubah selama proses ini.</div>
    @endif
    @if ($invoice->status === 'issued' && $whatsAppUrl)
        <p class="field-help no-print">WhatsApp akan membuka pesan siap kirim. Unduh PDF di atas dan lampirkan sendiri pada chat.</p>
    @endif
    @if ($isPastDue)
        <div class="alert alert-warning overdue-reminder no-print"><strong>Jatuh tempo telah lewat.</strong> Catat pembayaran yang diterima; pengingat otomatis hanya dikirim untuk invoice yang masih memiliki sisa pembayaran.</div>
    @endif
    @if ($invoice->number && $invoice->status === 'issued')
        <section class="panel no-print">
            <p class="eyebrow">PEMBAYARAN</p>
            <h2>Ringkasan pembayaran</h2>
            <div class="payment-summary-grid" aria-label="Ringkasan nilai pembayaran">
                <div class="payment-summary-card">
                    <span>Total invoice</span>
                    <strong>{{ $formatAmount($invoice->total) }}</strong>
                </div>
                <div class="payment-summary-card">
                    <span>Total dibayar</span>
                    <strong>{{ $formatAmount($totalPaid) }}</strong>
                </div>
                <div class="payment-summary-card {{ $paymentState === 'paid' ? 'payment-summary-card-settled' : 'payment-summary-card-balance' }}">
                    <span>Sisa pembayaran</span>
                    <strong>{{ $formatAmount($balanceDue) }}</strong>
                    <small>{{ $paymentStateLabels[$paymentState] }}</small>
                </div>
            </div>
            @if ($invoice->hasLegacyPaidStatus() && $totalPaid === 0)
                <p class="field-help">Status lunas ini berasal dari catatan lama; nominal pembayaran sebelumnya belum tercatat.</p>
            @endif
            @if ($balanceDue > 0)
                <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="stack-form">
                @csrf
                    <label for="payment-amount">Nominal diterima (Rupiah) <span class="required">*</span></label>
                    <input id="payment-amount" name="amount" type="number" min="1" max="{{ $balanceDue }}" step="1" inputmode="numeric" value="{{ old('amount') }}" required>
                    @error('amount')<span class="field-help" role="alert">{{ $message }}</span>@enderror
                    <label for="payment-date">Tanggal pembayaran <span class="required">*</span></label>
                    <input id="payment-date" name="paid_at" type="date" max="{{ today()->toDateString() }}" value="{{ old('paid_at', today()->toDateString()) }}" required>
                    @error('paid_at')<span class="field-help" role="alert">{{ $message }}</span>@enderror
                    <label for="payment-reference">Referensi pembayaran</label>
                    <input id="payment-reference" name="reference" type="text" maxlength="120" value="{{ old('reference') }}" placeholder="Contoh: nomor bukti transfer">
                    @error('reference')<span class="field-help" role="alert">{{ $message }}</span>@enderror
                    <label for="payment-notes">Catatan</label>
                    <textarea id="payment-notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                    @error('notes')<span class="field-help" role="alert">{{ $message }}</span>@enderror
                    <button class="button button-secondary" type="submit">Catat pembayaran</button>
                </form>
            @endif
            <h3>Riwayat pembayaran dan pengiriman</h3>
            @if ($paymentDeliveryTimeline->isNotEmpty())
                <ol class="payment-delivery-timeline" aria-label="Riwayat pembayaran dan pengiriman invoice">
                    @foreach ($paymentDeliveryTimeline as $timelineEntry)
                        <li class="payment-delivery-timeline-entry payment-delivery-timeline-{{ $timelineEntry['kind'] }}">
                            <span class="payment-delivery-timeline-marker" aria-hidden="true"></span>
                            <div class="payment-delivery-timeline-content">
                                <div class="payment-delivery-timeline-heading">
                                    <strong>{{ $timelineEntry['title'] }}</strong>
                                    <span class="payment-delivery-timeline-status payment-delivery-timeline-status-{{ $timelineEntry['status_class'] }}">{{ $timelineEntry['status'] }}</span>
                                </div>
                                @if ($timelineEntry['amount'])<strong class="payment-delivery-timeline-amount">{{ $timelineEntry['amount'] }}</strong>@endif
                                <span>{{ $timelineEntry['detail'] }}</span>
                                @if ($timelineEntry['reference'])<span>Referensi: {{ $timelineEntry['reference'] }}</span>@endif
                                @if ($timelineEntry['notes'])<span>{{ $timelineEntry['notes'] }}</span>@endif
                                <time datetime="{{ $timelineEntry['sort_at']->toIso8601String() }}">{{ $timelineEntry['date'] }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Belum ada pembayaran atau pengiriman email yang tercatat.</p>
            @endif
        </section>
    @endif
    <article id="invoice-document" class="invoice-paper invoice-document invoice-template-{{ $templateName }}" lang="{{ $documentLanguage }}">
        <header class="invoice-head">
            <div class="invoice-title-block">
                <span class="eyebrow">CV NADIA KARYA MANDIRI</span>
                <h2>{{ $documentLabels['commercial_title'] }}</h2>
            </div>
            <div class="invoice-number-block">
                <span class="eyebrow">{{ $documentLabels['invoice_number'] }}</span>
                <strong>{{ $invoice->number ?: 'DRAFT' }}</strong>
                <span class="invoice-category-badge">{{ $invoiceCategory }}</span>
                <span class="muted">{{ $documentLabels['issue_date'] }}: {{ $formatDate($invoice->issued_at) }}</span>
                @if ($invoice->due_at)<span class="muted">{{ $documentLabels['due_date'] }}: {{ $formatDate($invoice->due_at) }}</span>@endif
            </div>
        </header>
        <section class="invoice-parties">
            <div class="invoice-party invoice-party-seller">
                <span class="eyebrow">{{ $documentLabels['from'] }}</span>
                <img class="company-logo-screen" src="{{ $companyLogo }}" alt="Logo CV Nadia Karya Mandiri">
                <div class="seller-block">
                    <h2>{{ $company['name'] ?? 'Profil perusahaan belum disimpan' }}</h2>
                    <p class="company-description">{{ ($company['business_description'] ?? null) ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION }}</p>
                    <p>{{ $company['address'] ?? '' }}</p>
                    @if (!empty($company['email']))<p>{{ $company['email'] }}</p>@endif
                    @if (!empty($company['phone']))<p>{{ $company['phone'] }}</p>@endif
                    @if (!empty($company['website']))<p>{{ $company['website'] }}</p>@endif
                    @if (!empty($company['tax_id']))<p>NPWP: {{ $company['tax_id'] }}</p>@endif
                    @if (!empty($company['business_registration_number']))<p>NIB: {{ $company['business_registration_number'] }}</p>@endif
                </div>
            </div>
            <div class="invoice-party bill-to"><span class="eyebrow">{{ $documentLabels['billed_to'] }}</span><h3>{{ $customer['name'] ?? $invoice->customer?->name ?? '-' }}</h3>@if (!empty($customer['address']))<p>{!! nl2br(e($customer['address'])) !!}</p>@endif @if (!empty($customer['email']))<p>{{ $customer['email'] }}</p>@endif @if (!empty($customer['phone']))<p>{{ $customer['phone'] }}</p>@endif</div>
        </section>
        @if ($invoice->purchase_order_number)<p class="purchase-order-reference"><span class="eyebrow">{{ $documentLabels['purchase_order'] }}</span><strong>{{ $invoice->purchase_order_number }}</strong></p>@endif
        <div class="invoice-lines"><table>
            <thead><tr><th>{{ $documentLabels['description'] }}</th><th class="number-cell">{{ $documentLabels['quantity'] }}</th><th class="unit-cell">{{ $documentLabels['unit'] }}</th><th class="number-cell">{{ $documentLabels['unit_price'] }}</th><th class="number-cell">{{ $documentLabels['amount'] }}</th></tr></thead>
            <tbody>@foreach ($invoice->items as $item)
                <tr><td>{{ $item->description }}</td><td class="number-cell">{{ $formatQuantity($item->quantity) }}</td><td class="unit-cell">{{ $item->unit ?: '—' }}</td><td class="number-cell">{{ $formatAmount($item->unit_price) }}</td><td class="number-cell">{{ $formatAmount($item->line_total) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        <div class="invoice-total">
            <div class="total-row"><span>{{ $documentLabels['subtotal'] }}</span><strong>{{ $formatAmount($invoice->subtotal) }}</strong></div>
            @if ($invoice->discount_amount > 0)<div class="total-row"><span>{{ $documentLabels['discount'] }}</span><strong>- {{ $formatAmount($invoice->discount_amount) }}</strong></div>@endif
            @if ($invoice->tax_amount > 0)<div class="total-row"><span>{{ $documentLabels['tax'] }} ({{ $formatRate($invoice->tax_rate) }}%)</span><strong>{{ $formatAmount($invoice->tax_amount) }}</strong></div>@endif
            <div class="total-row grand-total"><span>{{ $documentLabels['total'] }}</span><strong>{{ $formatAmount($invoice->total) }}</strong></div>
        </div>
        @if ($invoice->payment_terms || !empty($company['bank_name']) || !empty($company['bank_account_number']) || !empty($company['bank_account_name']) || !empty($company['payment_instructions']) || $invoice->notes)
            <section class="invoice-notes">
                @if ($invoice->payment_terms)<h4>{{ $documentLabels['payment_terms'] }}</h4><p>{!! nl2br(e($invoice->payment_terms)) !!}</p>@endif
                @if (!empty($company['bank_name']) || !empty($company['bank_account_number']) || !empty($company['bank_account_name']) || !empty($company['payment_instructions']))
                    <h4>{{ $documentLabels['payment_information'] }}</h4>
                    @if (!empty($company['bank_name']))<p>{{ $documentLabels['bank'] }}: {{ $company['bank_name'] }}</p>@endif
                    @if (!empty($company['bank_account_number']))<p>{{ $documentLabels['account_number'] }}: {{ $company['bank_account_number'] }}</p>@endif
                    @if (!empty($company['bank_account_name']))<p>{{ $documentLabels['account_name'] }}: {{ $company['bank_account_name'] }}</p>@endif
                    @if (!empty($company['payment_instructions']))<p>{!! nl2br(e($company['payment_instructions'])) !!}</p>@endif
                @endif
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
    @if ($invoiceActivities->isNotEmpty())
        <section class="panel no-print"><h2>Aktivitas invoice</h2><div class="activity-list">
            @foreach ($invoiceActivities as $activity)
                <div class="activity-row"><strong>{{ $activityLabels[$activity->event] ?? str_replace('_', ' ', ucfirst($activity->event)) }}</strong><span>{{ $activity->reason ?: '' }}</span><small>{{ $activity->actor?->name ?? 'Sistem' }} · {{ $activity->created_at->format('d/m/Y H:i') }}</small></div>
            @endforeach
        </div></section>
    @endif
@endsection
