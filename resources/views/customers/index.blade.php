@extends('layouts.app')

@section('title', 'Pelanggan')

@section('content')
    <section class="page-heading">
        <div><p class="eyebrow">DATA PELANGGAN</p><h1>Pelanggan</h1><p class="muted">Simpan informasi pelanggan agar mudah dipilih saat membuat invoice.</p></div>
        <a class="button button-primary" href="{{ route('customers.create') }}">＋ Tambah pelanggan</a>
    </section>
    <form method="GET" class="search-bar">
        <label class="sr-only" for="customer-search">Cari pelanggan</label>
        <input id="customer-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau nomor telepon">
        <button class="button button-secondary" type="submit">Cari</button>
    </form>
    <div class="panel table-panel">
        @if ($customers->isEmpty())
            <div class="empty-state"><span class="empty-icon">◎</span><h2>Belum ada pelanggan</h2><p>Tambahkan informasi pelanggan untuk mulai membuat invoice.</p><a class="button button-primary" href="{{ route('customers.create') }}">Tambah pelanggan</a></div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Nama pelanggan</th><th>Email / telepon</th><th>Alamat</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>@foreach ($customers as $customer)
                    <tr><td data-label="Nama pelanggan"><strong>{{ $customer->name }}</strong></td><td data-label="Kontak">{{ $customer->email ?: 'Belum diisi' }}<br><span class="muted">{{ $customer->phone ?: 'Nomor telepon belum diisi' }}</span></td><td data-label="Alamat">{{ $customer->address ?: 'Belum diisi' }}</td><td class="table-actions"><a class="text-link" href="{{ route('customers.edit', $customer) }}">Ubah data</a></td></tr>
                @endforeach</tbody>
            </table></div>
            <div class="pagination">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
