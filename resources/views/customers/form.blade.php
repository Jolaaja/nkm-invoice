@extends('layouts.app')

@section('title', $customer->exists ? 'Ubah pelanggan' : 'Tambah pelanggan')

@section('content')
    <div class="page-heading compact-heading"><div><p class="eyebrow">DATA PELANGGAN</p><h1>{{ $customer->exists ? 'Ubah data pelanggan' : 'Tambah pelanggan' }}</h1><p class="muted">Informasi ini bisa dipakai kembali saat membuat invoice dan hanya dapat dilihat Admin.</p></div><a class="button button-quiet" href="{{ route('customers.index') }}">Kembali ke pelanggan</a></div>
    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="panel form-panel stack-form customer-form">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        <label for="name">Nama pelanggan <span class="required">*</span></label>
        <input id="name" name="name" value="{{ old('name', $customer->name) }}" maxlength="160" required autocomplete="organization">
        <div class="form-grid">
            <div><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $customer->email) }}" autocomplete="email"></div>
            <div><label for="phone">Telepon</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $customer->phone) }}" autocomplete="tel"></div>
        </div>
        <label for="address">Alamat</label><textarea id="address" name="address" rows="4" autocomplete="street-address">{{ old('address', $customer->address) }}</textarea>
        <div class="form-actions"><a class="button button-quiet" href="{{ route('customers.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan data pelanggan</button></div>
    </form>
@endsection
