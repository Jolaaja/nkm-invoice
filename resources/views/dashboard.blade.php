@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $activityLabels = [
            'draft_created' => 'Draft dibuat',
            'draft_updated' => 'Draft diperbarui',
            'issued' => 'Invoice diterbitkan',
            'payment_recorded' => 'Pembayaran dicatat',
            'email_sent' => 'Invoice dikirim melalui email',
            'email_delivery_failed' => 'Pengiriman email gagal',
            'correction_requested' => 'Koreksi diajukan',
            'cancellation_requested' => 'Pembatalan diajukan',
            'correction_draft_created' => 'Draft koreksi dibuat',
            'correction_approved' => 'Koreksi disetujui',
            'correction_rejected' => 'Koreksi ditolak',
            'cancellation_approved' => 'Pembatalan disetujui',
            'cancellation_rejected' => 'Pembatalan ditolak',
            'replaced' => 'Invoice digantikan',
        ];
    @endphp
    <section class="dashboard-hero">
        <div class="dashboard-hero-copy"><p class="eyebrow">RUANG KERJA NKM</p><h1>Selamat datang, {{ auth()->user()->name }}</h1><p>Pantau draft, pembayaran, dan invoice yang mendekati atau melewati jatuh tempo.</p><a class="button button-primary" href="{{ route('invoices.create') }}">＋ Buat invoice</a></div>
        <div class="dashboard-hero-art" aria-hidden="true"><div class="hero-document"><span></span><i></i><i></i><i></i><strong>INVOICE NKM</strong></div><span class="hero-spark hero-spark-one">✦</span><span class="hero-spark hero-spark-two">✦</span></div>
    </section>
    @if (!\App\Models\CompanyProfile::query()->exists())
        <div class="alert alert-warning"><strong>Lengkapi profil perusahaan.</strong> Nama, alamat, dan informasi pembayaran akan dicantumkan pada invoice. <a href="{{ route('admin.company.edit') }}">Lengkapi profil</a></div>
    @endif
    <div class="section-heading"><div><p class="eyebrow">RINGKASAN</p><h2>Aktivitas invoice</h2></div><a class="text-link" href="{{ route('invoices.index') }}">Lihat semua invoice →</a></div>
    <section class="stat-grid" aria-label="Ringkasan invoice">
        <a class="stat-card stat-card-draft" href="{{ route('invoices.index', ['status' => 'draft']) }}"><span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Belum diterbitkan</span><strong>{{ $draftCount }}</strong><span>Masih bisa dilanjutkan</span></a>
        <a class="stat-card stat-card-issued" href="{{ route('invoices.index', ['status' => 'issued']) }}"><span class="stat-icon" aria-hidden="true">▤</span><span class="stat-label">Sudah diterbitkan</span><strong>{{ $issuedCount }}</strong><span>Invoice yang sedang berjalan</span></a>
        <a class="stat-card stat-card-overdue" href="{{ route('invoices.index', ['status' => 'issued']) }}"><span class="stat-icon" aria-hidden="true">!</span><span class="stat-label">Lewat jatuh tempo</span><strong>{{ $overdueCount }}</strong><span>Masih memiliki saldo</span></a>
        <a class="stat-card stat-card-upcoming" href="{{ route('invoices.index', ['status' => 'issued']) }}"><span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Jatuh tempo 7 hari</span><strong>{{ $upcomingDueCount }}</strong><span>Termasuk yang jatuh tempo hari ini</span></a>
        <a class="stat-card stat-card-pending" href="{{ route('admin.change-requests.index') }}"><span class="stat-icon" aria-hidden="true">◷</span><span class="stat-label">Perlu ditinjau</span><strong>{{ $pendingRequestCount }}</strong><span>Permintaan perubahan invoice</span></a>
    </section>
    <section class="dashboard-operational-grid" aria-label="Pemantauan operasional invoice">
        <section class="panel dashboard-operational-panel dashboard-attention-panel">
            <div class="dashboard-panel-heading">
                <div><p class="eyebrow">TINDAK LANJUT</p><h2>Perlu perhatian</h2><p class="muted">Invoice terbit dengan saldo yang belum lunas.</p></div>
                <a class="text-link" href="{{ route('invoices.index', ['status' => 'issued']) }}">Daftar invoice →</a>
            </div>
            @if ($overdueInvoices->isEmpty() && $upcomingInvoices->isEmpty())
                <div class="dashboard-empty-state"><span aria-hidden="true">✓</span><div><strong>Semua terkendali</strong><p>Tidak ada invoice yang terlambat atau segera jatuh tempo.</p></div></div>
            @else
                @if ($overdueInvoices->isNotEmpty())
                    <div class="dashboard-attention-group">
                        <div class="dashboard-attention-heading"><strong>Lewat jatuh tempo</strong><span class="status status-overdue">{{ $overdueCount }}</span></div>
                        @foreach ($overdueInvoices as $invoice)
                            <a class="dashboard-invoice-row" href="{{ route('invoices.show', $invoice) }}">
                                <span class="dashboard-invoice-copy"><strong>{{ $invoice->number ?: 'Draft #'.$invoice->id }}</strong><span>{{ data_get($invoice->customer_snapshot, 'name') ?: ($invoice->customer?->name ?? '—') }}</span></span>
                                <span class="dashboard-invoice-balance"><strong>Rp {{ number_format($invoice->balanceDue(), 0, ',', '.') }}</strong><small>Terlambat {{ (int) abs($invoice->due_at->diffInDays(today())) }} hari</small></span>
                            </a>
                        @endforeach
                        @if ($overdueCount > $overdueInvoices->count())
                            <a class="dashboard-more-link" href="{{ route('invoices.index', ['status' => 'issued']) }}">Lihat {{ $overdueCount - $overdueInvoices->count() }} invoice terlambat lainnya →</a>
                        @endif
                    </div>
                @endif
                @if ($upcomingInvoices->isNotEmpty())
                    <div class="dashboard-attention-group">
                        <div class="dashboard-attention-heading"><strong>Segera jatuh tempo</strong><span class="status status-issued">{{ $upcomingDueCount }}</span></div>
                        @foreach ($upcomingInvoices as $invoice)
                            <a class="dashboard-invoice-row" href="{{ route('invoices.show', $invoice) }}">
                                <span class="dashboard-invoice-copy"><strong>{{ $invoice->number ?: 'Invoice #'.$invoice->id }}</strong><span>{{ data_get($invoice->customer_snapshot, 'name') ?: ($invoice->customer?->name ?? '—') }}</span></span>
                                <span class="dashboard-invoice-balance"><strong>Rp {{ number_format($invoice->balanceDue(), 0, ',', '.') }}</strong><small>@if ($invoice->due_at->isToday()) Jatuh tempo hari ini @else {{ (int) abs($invoice->due_at->diffInDays(today())) }} hari lagi · {{ $invoice->due_at->format('d/m/Y') }} @endif</small></span>
                            </a>
                        @endforeach
                        @if ($upcomingDueCount > $upcomingInvoices->count())
                            <a class="dashboard-more-link" href="{{ route('invoices.index', ['status' => 'issued']) }}">Lihat {{ $upcomingDueCount - $upcomingInvoices->count() }} invoice lainnya →</a>
                        @endif
                    </div>
                @endif
            @endif
        </section>
        <section class="panel dashboard-operational-panel dashboard-activity-panel">
            <div class="dashboard-panel-heading">
                <div><p class="eyebrow">TERBARU</p><h2>Aktivitas invoice</h2><p class="muted">Perubahan dan pembayaran terbaru.</p></div>
            </div>
            @if ($recentActivities->isEmpty())
                <div class="dashboard-empty-state"><span aria-hidden="true">◷</span><div><strong>Belum ada aktivitas</strong><p>Aktivitas invoice akan tercatat di sini.</p></div></div>
            @else
                <ol class="dashboard-activity-list">
                    @foreach ($recentActivities as $activity)
                        <li>
                            <a class="dashboard-activity-item" href="{{ route('invoices.show', $activity->invoice) }}">
                                <span class="dashboard-activity-marker" aria-hidden="true"></span>
                                <span class="dashboard-activity-copy">
                                    <strong>{{ $activityLabels[$activity->event] ?? ucfirst(str_replace('_', ' ', $activity->event)) }}</strong>
                                    <span>{{ $activity->invoice->number ?: 'Draft #'.$activity->invoice->id }}</span>
                                    @if ($activity->event === 'payment_recorded' && isset($activity->details['amount']))
                                        <small>Rp {{ number_format((int) $activity->details['amount'], 0, ',', '.') }}</small>
                                    @elseif ($activity->event === 'email_sent' && isset($activity->details['recipient']))
                                        <small>Kepada {{ $activity->details['recipient'] }}</small>
                                    @endif
                                    <small>{{ $activity->actor->name }} · {{ $activity->created_at->format('d/m/Y H:i') }}</small>
                                </span>
                                <span class="dashboard-activity-arrow" aria-hidden="true">→</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </section>
    <div class="section-heading"><div><p class="eyebrow">AKSES CEPAT</p><h2>Apa yang ingin Anda lakukan?</h2></div></div>
    <section class="quick-action-grid">
        <a class="quick-action-card" href="{{ route('invoices.create') }}"><span class="quick-action-icon">＋</span><span><strong>Buat invoice</strong><small>Isi rincian dan lihat pratinjau sebelum diterbitkan.</small></span><span class="quick-action-arrow" aria-hidden="true">→</span></a>
        <a class="quick-action-card" href="{{ route('invoices.index') }}"><span class="quick-action-icon">▤</span><span><strong>Cari invoice</strong><small>Lihat status, pembayaran, dan dokumen sebelumnya.</small></span><span class="quick-action-arrow" aria-hidden="true">→</span></a>
    </section>
@endsection
