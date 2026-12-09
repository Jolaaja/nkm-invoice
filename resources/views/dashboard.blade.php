@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="dashboard-hero">
        <div class="dashboard-hero-copy"><p class="eyebrow">RUANG KERJA NKM</p><h1>Selamat datang, {{ auth()->user()->name }}</h1><p>Semua tagihan dan data pelanggan Anda, tersusun rapi di satu tempat.</p><a class="button button-primary" href="{{ route('invoices.create') }}">＋ Buat invoice</a></div>
        <div class="dashboard-hero-art" aria-hidden="true"><div class="hero-document"><span></span><i></i><i></i><i></i><strong>Rp 12.500.000</strong></div><span class="hero-spark hero-spark-one">✦</span><span class="hero-spark hero-spark-two">✦</span></div>
    </section>
    @if (!\App\Models\CompanyProfile::query()->exists())
        <div class="alert alert-warning"><strong>Lengkapi profil perusahaan.</strong> Nama, alamat, dan informasi pembayaran akan dicantumkan pada invoice. <a href="{{ route('admin.company.edit') }}">Lengkapi profil</a></div>
    @endif
    <div class="section-heading"><div><p class="eyebrow">RINGKASAN</p><h2>Aktivitas invoice</h2></div><a class="text-link" href="{{ route('invoices.index') }}">Lihat semua invoice →</a></div>
    <section class="stat-grid" aria-label="Ringkasan invoice">
        <a class="stat-card stat-card-draft" href="{{ route('invoices.index', ['status' => 'draft']) }}"><span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Belum diterbitkan</span><strong>{{ $draftCount }}</strong><span>Masih bisa dilanjutkan</span></a>
        <a class="stat-card stat-card-issued" href="{{ route('invoices.index', ['status' => 'issued']) }}"><span class="stat-icon" aria-hidden="true">▤</span><span class="stat-label">Sudah diterbitkan</span><strong>{{ $issuedCount }}</strong><span>Invoice yang sedang berjalan</span></a>
        <a class="stat-card stat-card-pending" href="{{ route('admin.change-requests.index') }}"><span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Perlu ditinjau</span><strong>{{ $pendingRequestCount }}</strong><span>Permintaan perubahan invoice</span></a>
    </section>
    <div class="section-heading"><div><p class="eyebrow">AKSES CEPAT</p><h2>Apa yang ingin Anda lakukan?</h2></div></div>
    <section class="quick-action-grid">
        <a class="quick-action-card" href="{{ route('invoices.create') }}"><span class="quick-action-icon">＋</span><span><strong>Buat invoice</strong><small>Isi rincian dan lihat pratinjau sebelum diterbitkan.</small></span><span class="quick-action-arrow" aria-hidden="true">→</span></a>
        <a class="quick-action-card" href="{{ route('customers.index') }}"><span class="quick-action-icon">◎</span><span><strong>Kelola pelanggan</strong><small>Simpan dan perbarui informasi pelanggan.</small></span><span class="quick-action-arrow" aria-hidden="true">→</span></a>
        <a class="quick-action-card" href="{{ route('invoices.index') }}"><span class="quick-action-icon">▤</span><span><strong>Cari invoice</strong><small>Lihat status, pembayaran, dan dokumen sebelumnya.</small></span><span class="quick-action-arrow" aria-hidden="true">→</span></a>
    </section>
@endsection
