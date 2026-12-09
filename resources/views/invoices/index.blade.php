@extends('layouts.app')

@section('title', 'Riwayat invoice')

@section('content')
    @php($statusLabels = ['draft' => 'Draft', 'issued' => 'Terbit', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'])
    <section class="page-heading">
        <div><p class="eyebrow">DOKUMEN KOMERSIAL</p><h1>Riwayat invoice</h1><p class="muted">Cari invoice, pantau status, dan buka dokumen yang telah diterbitkan.</p></div>
        <a class="button button-primary" href="{{ route('invoices.create') }}">＋ Buat invoice</a>
    </section>
    <form method="GET" class="search-bar filter-bar">
        <label class="sr-only" for="invoice-search">Cari nomor atau pelanggan</label>
        <input id="invoice-search" type="search" name="q" value="{{ request('q') }}" placeholder="Nomor invoice atau nama pelanggan">
        <label class="sr-only" for="status-filter">Filter status</label>
        <select id="status-filter" name="status"><option value="">Semua status</option>
            @foreach (['draft' => 'Draft', 'issued' => 'Terbit', 'correction_pending' => 'Menunggu koreksi', 'cancellation_pending' => 'Menunggu pembatalan', 'cancelled' => 'Dibatalkan', 'replaced' => 'Digantikan'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="invoice-from">Tanggal mulai</label>
        <input id="invoice-from" type="date" name="from" value="{{ request('from') }}" aria-label="Tanggal mulai">
        <label class="sr-only" for="invoice-to">Tanggal akhir</label>
        <input id="invoice-to" type="date" name="to" value="{{ request('to') }}" aria-label="Tanggal akhir">
        <button class="button button-secondary" type="submit">Terapkan</button>
    </form>
    <div class="panel table-panel">
        @if ($invoices->isEmpty())
            <div class="empty-state"><span class="empty-icon">▤</span><h2>Belum ada invoice</h2><p>Invoice yang Anda buat akan muncul di sini.</p><a class="button button-primary" href="{{ route('invoices.create') }}">Buat invoice pertama</a></div>
        @else
            <div class="table-wrap invoice-list-table"><table>
                <thead><tr><th>Nomor</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td data-label="Nomor"><strong>{{ $invoice->number ?: 'Draft #'.$invoice->id }}</strong></td>
                        <td data-label="Pelanggan">{{ $invoice->customer_snapshot['name'] ?? $invoice->customer->name }}</td>
                        <td data-label="Tanggal">{{ $invoice->issued_at->format('d/m/Y') }}</td>
                        <td data-label="Total"><strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></td>
                        <td data-label="Status"><span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span></td>
                        <td data-label="Pembayaran">{{ $invoice->number ? ($invoice->payment_status ?: 'Belum diatur') : '—' }}</td>
                        <td class="table-actions"><a class="text-link" href="{{ route('invoices.show', $invoice) }}">Buka</a>@if ($invoice->number)<a class="text-link" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="invoice-mobile-list">
                @foreach ($invoices as $invoice)
                    <article class="invoice-mobile-card">
                        <div class="invoice-mobile-heading">
                            <strong>{{ $invoice->number ?: 'Draft #'.$invoice->id }}</strong>
                            <span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span>
                        </div>
                        <div class="invoice-mobile-customer">{{ $invoice->customer_snapshot['name'] ?? $invoice->customer->name }}</div>
                        <div class="invoice-mobile-meta"><span>Tanggal <strong>{{ $invoice->issued_at->format('d/m/Y') }}</strong></span><span>Total <strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></span></div>
                        @if ($invoice->number)<div class="invoice-mobile-meta"><span>Pembayaran <strong>{{ $invoice->payment_status ?: 'Belum diatur' }}</strong></span></div>@endif
                        <div class="invoice-mobile-actions">
                            <a class="button button-secondary button-small" href="{{ route('invoices.show', $invoice) }}">Buka invoice</a>
                            @if ($invoice->number)<a class="button button-quiet button-small" href="{{ route('invoices.pdf', $invoice) }}">Unduh PDF</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
