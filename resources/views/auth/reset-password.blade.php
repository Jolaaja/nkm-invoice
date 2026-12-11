<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kata sandi baru · NKM Invoice</title>
    @include('partials.theme-init')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
<main class="auth-card auth-card-standalone">
    <a class="brand auth-brand" href="{{ route('login') }}"><img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt=""><span><strong>NKM</strong><small>INVOICE OFFICE</small></span></a>
    <p class="eyebrow">BANTUAN AKUN · LANGKAH 2 DARI 2</p>
    <h1>Buat kata sandi baru</h1>
    <p class="muted">Gunakan email yang sama dengan penerima tautan pemulihan.</p>
    <ol class="password-flow-steps" aria-label="Alur pemulihan kata sandi">
        <li class="is-complete"><span class="password-flow-number" aria-hidden="true">✓</span><span><strong>Tautan dikirim</strong><small>Berlaku selama 60 menit.</small></span></li>
        <li class="is-current" aria-current="step"><span class="password-flow-number">2</span><span><strong>Buat kata sandi baru</strong><small>Setelah tersimpan, masuk kembali.</small></span></li>
    </ol>
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.update') }}" class="stack-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email akun Admin</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
        <label for="password">Kata sandi baru</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <small class="field-help">Minimal 12 karakter. Frasa yang mudah diingat boleh digunakan.</small>
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <button class="button button-primary button-wide" type="submit">Simpan kata sandi baru</button>
    </form>
    <div class="auth-flow-links">
        <a class="text-link" href="{{ route('password.request') }}">Tautan kedaluwarsa? Minta tautan baru</a>
        <a class="text-link" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </div>
</main>
</body>
</html>
