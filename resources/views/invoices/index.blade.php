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
        <button class="button button-secondary" type="submit">Terapkan</button>
    </form>
    <div class="panel table-panel">
        @if ($invoices->isEmpty())
            <div class="empty-state"><span class="empty-icon">▤</span><h2>Belum ada invoice</h2><p>Invoice yang Anda buat akan muncul di sini.</p><a class="button button-primary" href="{{ route('invoices.create') }}">Buat invoice pertama</a></div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Nomor / tanggal</th><th>Pelanggan</th><th>Total</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td data-label="Nomor / tanggal"><strong>{{ $invoice->number ?: 'Draft #'.$invoice->id }}</strong><br><span class="muted">{{ $invoice->issued_at->format('d/m/Y') }}</span></td>
                        <td data-label="Pelanggan">{{ $invoice->customer_snapshot['name'] ?? $invoice->customer->name }}</td>
                        <td data-label="Total"><strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></td>
                        <td data-label="Status"><span class="status status-{{ $invoice->status }}">{{ $statusLabels[$invoice->status] ?? $invoice->status }}</span></td>
                        <td class="table-actions"><a class="text-link" href="{{ route('invoices.show', $invoice) }}">Buka</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
