<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · NKM Invoice</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
<main class="auth-card">
    <a class="brand auth-brand" href="{{ route('login') }}">
        <img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt=""><span><strong>NKM</strong><small>INVOICE OFFICE</small></span>
    </a>
    <p class="eyebrow">PORTAL STAF</p>
    <h1>Selamat datang kembali</h1>
    <p class="muted">Masuk dengan akun staf pribadi Anda untuk mengelola invoice NKM.</p>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('login.store') }}" class="stack-form">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button button-primary button-wide" type="submit">Masuk ke aplikasi</button>
    </form>
    <a class="text-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
    <p class="auth-note">Akses khusus pengguna terdaftar. Hubungi Admin jika akun Anda belum aktif.</p>
</main>
</body>
</html>
