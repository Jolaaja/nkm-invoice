@extends('layouts.app')

@section('title', 'Profil perusahaan')

@section('content')
    <section class="page-heading"><div><p class="eyebrow">PENGELOLAAN PERUSAHAAN</p><h1>Profil perusahaan</h1><p class="muted">Informasi ini akan tercantum pada invoice baru. Invoice yang sudah diterbitkan tidak berubah.</p></div></section>
    <form method="POST" action="{{ route('admin.company.update') }}" enctype="multipart/form-data" class="panel form-panel stack-form company-profile-form">
        @csrf @method('PUT')
        <label for="name">Nama perusahaan <span class="required">*</span></label><input id="name" name="name" value="{{ old('name', $profile->name ?: 'CV Nadia Karya Mandiri') }}" maxlength="160" required>
        <label for="business_description">Bidang usaha <span class="required">*</span></label><textarea id="business_description" name="business_description" rows="2" maxlength="500" required placeholder="Contoh: Operasional Tambang, Keuangan, dan Logistik">{{ old('business_description', $profile->business_description ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION) }}</textarea><span class="field-help">Ditampilkan di bagian profil perusahaan pada invoice.</span>
        <label for="address">Alamat <span class="required">*</span></label><textarea id="address" name="address" rows="4" maxlength="2000" required>{{ old('address', $profile->address) }}</textarea>
        <div class="form-grid">
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $profile->email) }}"></div>
            <div><label for="phone">Telepon</label><input id="phone" type="tel" name="phone" value="{{ old('phone', $profile->phone) }}"></div>
        </div>
        <label for="website">Website</label><input id="website" type="url" name="website" value="{{ old('website', $profile->website) }}" placeholder="https://">
        <div class="section-title"><span class="section-number">#</span><div><h2>Format nomor invoice</h2><p class="muted">Nomor yang sudah terbit tidak berubah saat format diperbarui.</p></div></div>
        <div class="form-grid">
            <div><label for="invoice_number_prefix">Awalan nomor</label><input id="invoice_number_prefix" name="invoice_number_prefix" value="{{ old('invoice_number_prefix', $profile->invoice_number_prefix ?: 'NKM/INV') }}" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9._/-]*[A-Za-z0-9]|[A-Za-z0-9]" required><span class="field-help">Contoh: NKM/INV. Hindari spasi; urutan nomor tetap berlanjut.</span></div>
            <div><label for="invoice_number_padding">Jumlah digit minimum</label><input id="invoice_number_padding" name="invoice_number_padding" type="number" min="1" max="10" value="{{ old('invoice_number_padding', $profile->invoice_number_padding ?: 4) }}" required><span class="field-help">Contoh 4 menghasilkan NKM/INV/0001.</span></div>
        </div>
        <div class="section-title"><span class="section-number">ID</span><div><h2>Identitas legal <span class="optional-label">Opsional</span></h2><p class="muted">Isi sesuai dokumen resmi perusahaan; hanya data yang diisi akan dicetak.</p></div></div>
        <div class="form-grid">
            <div><label for="tax_id">NPWP</label><input id="tax_id" name="tax_id" value="{{ old('tax_id', $profile->tax_id) }}" maxlength="40" autocomplete="off"></div>
            <div><label for="business_registration_number">NIB</label><input id="business_registration_number" name="business_registration_number" value="{{ old('business_registration_number', $profile->business_registration_number) }}" maxlength="40" autocomplete="off"></div>
        </div>
        <div class="section-title"><span class="section-number">Rp</span><div><h2>Rekening pembayaran <span class="optional-label">Opsional</span></h2><p class="muted">Detail ini ditambahkan ke invoice agar pelanggan dapat membayar dengan jelas.</p></div></div>
        <div class="form-grid">
            <div><label for="bank_name">Nama bank</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $profile->bank_name) }}" maxlength="120" autocomplete="organization"></div>
            <div><label for="bank_account_number">Nomor rekening</label><input id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $profile->bank_account_number) }}" maxlength="80" inputmode="numeric" autocomplete="off"></div>
            <div class="field-span-two"><label for="bank_account_name">Nama pemilik rekening</label><input id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $profile->bank_account_name) }}" maxlength="160" autocomplete="name"></div>
        </div>
        <label for="payment_instructions">Instruksi pembayaran tambahan</label><textarea id="payment_instructions" name="payment_instructions" rows="3" maxlength="2000" placeholder="Contoh: Cantumkan nomor invoice sebagai berita transfer">{{ old('payment_instructions', $profile->payment_instructions) }}</textarea>
        <div><label for="logo">Logo perusahaan</label><input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"><span class="field-help">Pilih gambar PNG, JPG, atau WEBP. Ukuran maksimal 2 MB.</span>
            <p class="current-logo">Logo pada invoice: <img src="{{ $profile->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($profile->logo_path) ? \Illuminate\Support\Facades\Storage::disk('public')->url($profile->logo_path) : asset('images/nkm-logo-mark.png') }}" alt="Logo CV Nadia Karya Mandiri"></p>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Simpan profil perusahaan</button></div>
    </form>
@endsection
