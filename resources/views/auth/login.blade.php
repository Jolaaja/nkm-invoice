<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · NKM Invoice</title>
    @include('partials.theme-init')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
<main class="auth-layout">
    <section class="auth-story">
        <a class="brand auth-story-brand" href="{{ route('login') }}" aria-label="NKM Invoice Office">
            <img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt=""><span><strong>NKM</strong><small>INVOICE OFFICE</small></span>
        </a>
        <div class="auth-story-copy">
            <p class="auth-kicker">HALAMAN ADMIN NKM</p>
            <h1>Invoice tersusun.<br>Kerja lebih mudah.</h1>
            <p>Buat, periksa, dan cetak invoice dengan alur yang jelas dan perhitungan yang tepat.</p>
        </div>
        <div class="auth-visual-stage" aria-hidden="true">
            <span class="auth-motion auth-motion-orb"></span>
            <span class="auth-motion auth-motion-drift"></span>
            <span class="auth-motion auth-motion-halo"></span>
            <div class="auth-avatar auth-avatar-one">
                <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="8"></circle><path d="M8 43c.8-9.4 7-15 16-15s15.2 5.6 16 15"></path></svg>
            </div>
            <div class="auth-avatar auth-avatar-two">
                <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="8"></circle><path d="M8 43c.8-9.4 7-15 16-15s15.2 5.6 16 15"></path></svg>
            </div>
            <div class="auth-avatar auth-avatar-three">
                <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="8"></circle><path d="M8 43c.8-9.4 7-15 16-15s15.2 5.6 16 15"></path></svg>
            </div>
            <div class="auth-preview-card">
                <span class="auth-preview-label">CONTOH TOTAL INVOICE</span>
                <span class="auth-preview-line"></span>
                <span class="auth-preview-number">Rp 12.500.000</span>
                <span class="auth-preview-caption">Tersusun rapi dan siap dicetak.</span>
            </div>
        </div>
        <p class="auth-story-footer">OPERASIONAL TAMBANG <span>·</span> KEUANGAN <span>·</span> LOGISTIK</p>
    </section>
    <section class="auth-card">
        <p class="eyebrow">AKUN ADMIN</p>
        <h2>Selamat datang kembali</h2>
        <p class="muted">Masuk untuk mengelola invoice NKM.</p>
        @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.store') }}" class="stack-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="button button-primary button-wide" type="submit">Masuk</button>
        </form>
        <p class="auth-recovery-link">Tidak bisa masuk? <a href="{{ route('password.request') }}">Pulihkan kata sandi</a></p>
        <p class="auth-note">Halaman ini hanya dapat dibuka oleh Admin NKM.</p>
    </section>
</main>
</body>
</html>
