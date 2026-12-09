@extends('layouts.app')

@section('title', 'Profil perusahaan')

@section('content')
    <section class="page-heading"><div><p class="eyebrow">PENGATURAN ADMIN</p><h1>Profil perusahaan</h1><p class="muted">Informasi disalin ke invoice saat diterbitkan sehingga invoice lama tetap menjadi catatan yang akurat.</p></div></section>
    <form method="POST" action="{{ route('admin.company.update') }}" enctype="multipart/form-data" class="panel form-panel stack-form">
        @csrf @method('PUT')
        <label for="name">Nama perusahaan <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $profile->name ?: 'CV Nadia Karya Mandiri') }}" maxlength="160" required>
        <label for="business_description">Keterangan usaha <span class="required">*</span></label><textarea id="business_description" name="business_description" rows="2" maxlength="500" required placeholder="Contoh: Operasional Tambang | Keuangan | Logistik">{{ old('business_description', $profile->business_description ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION) }}</textarea><span class="field-help">Ditampilkan sebagai keterangan CV pada invoice.</span>
        <label for="address">Alamat <span class="required">*</span></label><textarea id="address" name="address" rows="4" maxlength="2000" required>{{ old('address', $profile->address) }}</textarea>
        <div class="form-grid">
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $profile->email) }}"></div>
            <div><label for="phone">Telepon</label><input id="phone" type="tel" name="phone" value="{{ old('phone', $profile->phone) }}"></div>
        </div>
        <label for="website">Website</label><input id="website" type="url" name="website" value="{{ old('website', $profile->website) }}" placeholder="https://">
        <label for="payment_instructions">Informasi pembayaran</label><textarea id="payment_instructions" name="payment_instructions" rows="3" maxlength="2000" placeholder="Contoh: nama bank dan instruksi transfer">{{ old('payment_instructions', $profile->payment_instructions) }}</textarea>
        <div><label for="logo">Logo perusahaan</label><input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"><span class="field-help">PNG, JPG, atau WEBP; maksimum 2 MB. Logo tampil pada invoice.</span>
            <p class="current-logo">Logo pada invoice: <img src="{{ $profile->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($profile->logo_path) ? \Illuminate\Support\Facades\Storage::disk('public')->url($profile->logo_path) : asset('images/nkm-logo-mark.png') }}" alt="Logo CV Nadia Karya Mandiri"></p>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Simpan profil</button></div>
    </form>
@endsection
