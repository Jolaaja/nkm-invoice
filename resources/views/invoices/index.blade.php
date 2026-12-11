@extends('layouts.app')

@section('title', 'Riwayat invoice')

@section('content')
    @php($statusLabels = ['draft' => 'Belum diterbitkan', 'issued' => 'Diterbitkan', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'])
    @php($paymentStateLabels = ['unpaid' => 'Belum dibayar', 'partially_paid' => 'Dibayar sebagian', 'paid' => 'Lunas'])
    <section class="page-heading">
        <div><p class="eyebrow">INVOICE NKM</p><h1>Invoice</h1><p class="muted">Cari invoice, periksa status, dan buka dokumennya.</p></div>
        <a class="button button-primary" href="{{ route('invoices.create') }}">＋ Buat invoice</a>
    </section>
    <form method="GET" class="panel invoice-filter-panel">
        <div class="filter-heading"><div><strong>Cari invoice</strong><span>Gunakan nama pelanggan, nomor, status, atau tanggal.</span></div></div>
        <div class="search-bar filter-bar">
            <label class="sr-only" for="invoice-search">Cari nomor invoice atau nama pelanggan</label>
            <input id="invoice-search" type="search" name="q" value="{{ request('q') }}" placeholder="Contoh: NKM/INV/0001 atau nama pelanggan">
            <label class="sr-only" for="status-filter">Pilih status invoice</label>
            <select id="status-filter" name="status"><option value="">Semua status</option>
            @foreach (['draft' => 'Belum diterbitkan', 'issued' => 'Diterbitkan', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
            </select>
            <label class="filter-date-field" for="invoice-from"><span>Dari tanggal</span><input id="invoice-from" type="date" name="from" value="{{ request('from') }}"></label>
            <label class="filter-date-field" for="invoice-to"><span>Sampai tanggal</span><input id="invoice-to" type="date" name="to" value="{{ request('to') }}"></label>
            <button class="button button-secondary" type="submit">Terapkan filter</button>
            @if (request()->hasAny(['q', 'status', 'from', 'to']))<a class="button button-quiet" href="{{ route('invoices.index') }}">Hapus filter</a>@endif
        </div>
    </form>
    <div class="panel table-panel">
        @if ($invoices->isEmpty())
            <div class="empty-state"><span class="empty-icon">▤</span><h2>Invoice belum ditemukan</h2><p>Coba ubah kata pencarian atau filter. Invoice baru juga akan muncul di halaman ini.</p><a class="button button-primary" href="{{ route('invoices.create') }}">Buat invoice</a></div>
        @else
            <div class="table-panel-heading"><div><strong>Daftar invoice</strong><span>{{ $invoices->total() }} invoice ditemukan</span></div></div>
            <div class="table-wrap invoice-list-table"><table>
                <thead><tr><th>Nomor invoice</th><th>Pelanggan</th><th>Tanggal</th><th>Jatuh tempo</th><th class="amount-column">Total</th><th>Status invoice</th><th>Status pembayaran</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    @php($isPastDue = $invoice->isPastDue())
                    @php($paymentState = $invoice->paymentState())
                    <tr>
                        <td data-label="Nomor invoice"><strong>{{ $invoice->number ?: 'Belum diterbitkan #'.$invoice->id }}</strong><br><span class="invoice-category-badge">{{ trans('invoice.document.categories.'.$invoice->invoice_category, [], 'id') }}</span></td>
                        <td data-label="Pelanggan">{{ data_get($invoice->customer_snapshot, 'name') ?: ($invoice->customer?->name ?? '—') }}</td>
                        <td data-label="Tanggal">{{ $invoice->issued_at->format('d/m/Y') }}</td>
                        <td data-label="Jatuh tempo">{{ $invoice->due_at?->format('d/m/Y') ?: '—' }} @if ($isPastDue)<span class="status status-overdue">Lewat · konfirmasi</span>@endif</td>
                        <td data-label="Total" class="amount-column"><strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></td>
                        <td data-label="Status"><span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span></td>
                        <td data-label="Status pembayaran">{{ $invoice->number ? $paymentStateLabels[$paymentState].' · Sisa Rp '.number_format($invoice->balanceDue(), 0, ',', '.') : '—' }}</td>
                        <td class="table-actions"><a class="text-link" href="{{ route('invoices.show', $invoice) }}">Buka</a>@if ($invoice->number)<a class="text-link" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="invoice-mobile-list">
                @foreach ($invoices as $invoice)
                    @php($isPastDue = $invoice->isPastDue())
                    @php($paymentState = $invoice->paymentState())
                    <article class="invoice-mobile-card">
                        <div class="invoice-mobile-heading">
                            <strong>{{ $invoice->number ?: 'Belum diterbitkan #'.$invoice->id }}</strong>
                            <span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span>
                        </div>
                        <span class="invoice-category-badge">{{ trans('invoice.document.categories.'.$invoice->invoice_category, [], 'id') }}</span>
                        <div class="invoice-mobile-customer">{{ data_get($invoice->customer_snapshot, 'name') ?: ($invoice->customer?->name ?? '—') }}</div>
                        <div class="invoice-mobile-meta"><span>Tanggal <strong>{{ $invoice->issued_at->format('d/m/Y') }}</strong></span><span>Total <strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></span></div>
                        @if ($invoice->number)
                            <div class="invoice-mobile-payment invoice-mobile-payment-{{ $paymentState }}" aria-label="Status pembayaran dan sisa invoice">
                                <div class="invoice-mobile-payment-heading">
                                    <span>Pembayaran</span>
                                    <strong class="invoice-mobile-payment-status">{{ $paymentStateLabels[$paymentState] }}</strong>
                                </div>
                                <div class="invoice-mobile-payment-balance">
                                    <span>Sisa pembayaran</span>
                                    <strong>Rp {{ number_format($invoice->balanceDue(), 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @endif
                        @if ($invoice->due_at)<div class="invoice-mobile-meta"><span>Jatuh tempo <strong>{{ $invoice->due_at->format('d/m/Y') }} @if ($isPastDue) · Lewat, konfirmasi pembayaran @endif</strong></span></div>@endif
                        <div class="invoice-mobile-actions">
                            <a class="button button-secondary button-small" href="{{ route('invoices.show', $invoice) }}">Lihat invoice</a>
                            @if ($invoice->number)<a class="button button-quiet button-small" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
