<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemulihan kata sandi · NKM Invoice</title>
    @include('partials.theme-init')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
<main class="auth-card auth-card-standalone">
    <a class="brand auth-brand" href="{{ route('login') }}"><img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt=""><span><strong>NKM</strong><small>INVOICE OFFICE</small></span></a>
    <p class="eyebrow">BANTUAN AKUN · LANGKAH 1 DARI 2</p>
    <h1>Kirim tautan pemulihan</h1>
    <p class="muted">Masukkan email akun Admin untuk memulai pemulihan kata sandi.</p>
    <ol class="password-flow-steps" aria-label="Alur pemulihan kata sandi">
        <li class="is-current" aria-current="step"><span class="password-flow-number">1</span><span><strong>Kirim tautan</strong><small>Masukkan email akun Admin.</small></span></li>
        <li><span class="password-flow-number">2</span><span><strong>Buat kata sandi baru</strong><small>Buka tautan dari email NKM.</small></span></li>
    </ol>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="stack-form">
        @csrf
        <label for="email">Email akun Admin</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        <button class="button button-primary button-wide" type="submit">Kirim tautan pemulihan</button>
    </form>
    <a class="text-link" href="{{ route('login') }}">Kembali ke halaman masuk</a>
</main>
</body>
</html>
