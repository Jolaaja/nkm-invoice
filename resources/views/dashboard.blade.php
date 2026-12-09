@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="page-heading">
        <div><p class="eyebrow">RUANG KERJA NKM</p><h1>Selamat datang, {{ auth()->user()->name }}</h1><p class="muted">Kelola invoice komersial Anda dengan aman dari satu tempat.</p></div>
        <a class="button button-primary" href="{{ route('invoices.create') }}">＋ Buat invoice</a>
    </section>
    @if (auth()->user()->isAdmin() && !\App\Models\CompanyProfile::query()->exists())
        <div class="alert alert-warning"><strong>Lengkapi profil perusahaan.</strong> Data ini akan tampil pada invoice yang diterbitkan. <a href="{{ route('admin.company.edit') }}">Atur profil NKM</a></div>
    @endif
    <section class="stat-grid" aria-label="Ringkasan invoice">
        <a class="stat-card" href="{{ route('invoices.index', ['status' => 'draft']) }}"><span class="stat-label">Draft</span><strong>{{ $draftCount }}</strong><span>Belum diterbitkan</span></a>
        <a class="stat-card" href="{{ route('invoices.index') }}"><span class="stat-label">Invoice berjalan</span><strong>{{ $issuedCount }}</strong><span>Terbit atau menunggu proses</span></a>
        @if (auth()->user()->isAdmin())
            <a class="stat-card" href="{{ route('admin.change-requests.index') }}"><span class="stat-label">Menunggu persetujuan</span><strong>{{ $pendingRequestCount }}</strong><span>Koreksi atau pembatalan</span></a>
            <a class="stat-card" href="{{ route('admin.users.index') }}"><span class="stat-label">Akun staf</span><strong>{{ $staffCount }}</strong><span>Pengguna terdaftar</span></a>
        @endif
    </section>
    <section class="panel welcome-panel">
        <div><p class="eyebrow">MULAI DENGAN MUDAH</p><h2>Buat dan kirim invoice secara profesional</h2><p class="muted">Simpan draft, terbitkan nomor unik, lalu unduh PDF siap cetak. Invoice yang terbit tersimpan sebagai dokumen tetap dengan riwayat aktivitas.</p></div>
        <div class="quick-actions"><a class="button button-secondary" href="{{ route('customers.create') }}">Tambah pelanggan</a><a class="text-link" href="{{ route('invoices.index') }}">Lihat riwayat invoice →</a></div>
    </section>
@endsection
