@extends('layouts.app')

@section('title', $invoice->exists ? 'Ubah draft invoice' : 'Buat invoice')

@php
    $itemRows = old('items');
    if (! is_array($itemRows)) {
        $itemRows = $invoice->exists
            ? $invoice->items->map(fn ($item) => ['description' => $item->description, 'quantity' => $item->quantity, 'unit_price' => $item->unit_price])->all()
            : [['description' => '', 'quantity' => '1', 'unit_price' => '']];
    }
@endphp

@section('content')
    <div class="page-heading compact-heading"><div><p class="eyebrow">DOKUMEN KOMERSIAL</p><h1>{{ $invoice->exists ? 'Ubah draft invoice' : 'Buat invoice baru' }}</h1><p class="muted">Total dihitung dan divalidasi kembali oleh server sebelum tersimpan.</p></div><a class="button button-quiet" href="{{ route('invoices.index') }}">Kembali ke riwayat</a></div>
    <form method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" class="stack-form invoice-form">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        <section class="panel form-panel">
            <div class="section-title"><span class="section-number">01</span><div><h2>Pelanggan dan tanggal</h2><p class="muted">Pilih data pelanggan yang sudah tersimpan.</p></div></div>
            <div class="form-grid form-grid-three">
                <div class="field-span-two"><label for="customer_id">Pelanggan <span class="required">*</span></label>
                    <select id="customer_id" name="customer_id" required><option value="">Pilih pelanggan</option>
                        @foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id', $invoice->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>@endforeach
                    </select>
                    @if ($customers->isEmpty())<span class="field-help">Belum ada pelanggan. <a href="{{ route('customers.create') }}">Tambah pelanggan</a> terlebih dahulu.</span>@endif
                </div>
                <div><label for="issued_at">Tanggal invoice <span class="required">*</span></label><input id="issued_at" name="issued_at" type="date" value="{{ old('issued_at', optional($invoice->issued_at)->format('Y-m-d')) }}" required></div>
                <div><label for="due_at">Jatuh tempo</label><input id="due_at" name="due_at" type="date" value="{{ old('due_at', optional($invoice->due_at)->format('Y-m-d')) }}"><span class="field-help">Bawaan 14 hari; boleh dikosongkan.</span></div>
            </div>
        </section>
        <section class="panel form-panel">
            <div class="section-title"><span class="section-number">02</span><div><h2>Rincian barang atau jasa</h2><p class="muted">Harga dalam Rupiah tanpa pajak. Maksimal 100 baris.</p></div></div>
            <div id="invoice-items" class="invoice-items">
                @foreach ($itemRows as $index => $item)
                    <div class="item-row" data-item-row>
                        <div class="item-description"><label for="item-description-{{ $index }}">Deskripsi <span class="required">*</span></label><input id="item-description-{{ $index }}" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="255" required></div>
                        <div><label for="item-quantity-{{ $index }}">Kuantitas</label><input id="item-quantity-{{ $index }}" name="items[{{ $index }}][quantity]" type="number" min="0.001" max="1000000" step="0.001" value="{{ $item['quantity'] ?? '1' }}" data-quantity required></div>
                        <div><label for="item-price-{{ $index }}">Harga satuan (Rp)</label><input id="item-price-{{ $index }}" name="items[{{ $index }}][unit_price]" type="number" min="0" max="1000000000" step="1" value="{{ $item['unit_price'] ?? '' }}" data-price required></div>
                        <div class="item-total"><span>Jumlah</span><strong data-line-total>Rp 0</strong><button class="button button-quiet button-small remove-item" type="button" aria-label="Hapus baris">Hapus</button></div>
                    </div>
                @endforeach
            </div>
            <template id="item-template"><div class="item-row" data-item-row>
                <div class="item-description"><label for="item-description-__INDEX__">Deskripsi <span class="required">*</span></label><input id="item-description-__INDEX__" name="items[__INDEX__][description]" maxlength="255" required></div>
                <div><label for="item-quantity-__INDEX__">Kuantitas</label><input id="item-quantity-__INDEX__" name="items[__INDEX__][quantity]" type="number" min="0.001" max="1000000" step="0.001" value="1" data-quantity required></div>
                <div><label for="item-price-__INDEX__">Harga satuan (Rp)</label><input id="item-price-__INDEX__" name="items[__INDEX__][unit_price]" type="number" min="0" max="1000000000" step="1" data-price required></div>
                <div class="item-total"><span>Jumlah</span><strong data-line-total>Rp 0</strong><button class="button button-quiet button-small remove-item" type="button" aria-label="Hapus baris">Hapus</button></div>
            </div></template>
            <button id="add-item" class="button button-secondary" type="button">＋ Tambah baris</button>
            <div class="total-preview"><span>Perkiraan total <small>(dihitung ulang di server)</small></span><strong id="invoice-total">Rp 0</strong></div>
        </section>
        <section class="panel form-panel">
            <div class="section-title"><span class="section-number">03</span><div><h2>Syarat dan catatan</h2><p class="muted">Informasi tambahan untuk pelanggan.</p></div></div>
            <label for="payment_terms">Syarat pembayaran</label><textarea id="payment_terms" name="payment_terms" rows="2" maxlength="1000">{{ old('payment_terms', $invoice->payment_terms) }}</textarea>
            <label for="notes">Catatan</label><textarea id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $invoice->notes) }}</textarea>
        </section>
        <div class="form-actions sticky-actions"><a class="button button-quiet" href="{{ route('invoices.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan sebagai draft</button></div>
    </form>
    <script>
        (() => {
            const list = document.getElementById('invoice-items');
            const template = document.getElementById('item-template');
            const total = document.getElementById('invoice-total');
            const format = (amount) => 'Rp ' + Math.round(amount).toLocaleString('id-ID');
            const recalculate = () => {
                let sum = 0;
                list.querySelectorAll('[data-item-row]').forEach((row) => {
                    const quantity = Number(row.querySelector('[data-quantity]').value) || 0;
                    const price = Number(row.querySelector('[data-price]').value) || 0;
                    const amount = Math.round(quantity * price);
                    row.querySelector('[data-line-total]').textContent = format(amount);
                    sum += amount;
                });
                total.textContent = format(sum);
            };
            document.getElementById('add-item').addEventListener('click', () => {
                const index = Math.max(-1, ...Array.from(list.querySelectorAll('[name^="items["]'), (input) => {
                    const match = input.name.match(/^items\[(\d+)\]/);
                    return match ? Number(match[1]) : -1;
                })) + 1;
                list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
                recalculate();
            });
            list.addEventListener('input', recalculate);
            list.addEventListener('click', (event) => {
                if (event.target.closest('.remove-item') && list.querySelectorAll('[data-item-row]').length > 1) {
                    event.target.closest('[data-item-row]').remove();
                    recalculate();
                }
            });
            recalculate();
        })();
    </script>
@endsection
