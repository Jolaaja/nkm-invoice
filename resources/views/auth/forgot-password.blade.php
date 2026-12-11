<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pemulihan kata sandi · NKM Invoice</title>@include('partials.theme-init')<link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body class="auth-page"><main class="auth-card auth-card-standalone">
    <a class="brand auth-brand" href="{{ route('login') }}"><img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt=""><span><strong>NKM</strong><small>INVOICE OFFICE</small></span></a>
    <p class="eyebrow">BANTUAN AKUN</p><h1>Lupa kata sandi?</h1>
    <p class="muted">Masukkan email akun Admin. Jika email terdaftar, kami akan mengirim tautan untuk membuat kata sandi baru.</p>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" class="stack-form">
        @csrf<label for="email">Alamat email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        <button class="button button-primary button-wide" type="submit">Kirim tautan</button>
    </form><a class="text-link" href="{{ route('login') }}">Kembali ke halaman masuk</a>
</main></body></html>
