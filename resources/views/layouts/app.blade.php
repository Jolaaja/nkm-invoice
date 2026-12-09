<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · NKM Invoice</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@yield('body-class')">
<header class="site-header">
    <a class="brand" href="{{ route('dashboard') }}" aria-label="NKM Invoice, beranda">
        <img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt="">
        <span><strong>NKM</strong><small>INVOICE OFFICE</small></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" onclick="document.getElementById('primary-nav').classList.toggle('is-open'); this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') !== 'true')">Menu</button>
    <nav id="primary-nav" class="primary-nav" aria-label="Navigasi utama">
        <a href="{{ route('dashboard') }}">Beranda</a>
        <a href="{{ route('invoices.index') }}">Invoice</a>
        <a href="{{ route('customers.index') }}">Pelanggan</a>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.users.index') }}">Akun staf</a>
            <a href="{{ route('admin.company.edit') }}">Profil perusahaan</a>
            <a href="{{ route('admin.change-requests.index') }}">Persetujuan</a>
        @endif
    </nav>
    <div class="account-menu">
        <span class="account-name">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-quiet button-small" type="submit">Keluar</button></form>
    </div>
</header>
<main class="page-shell @yield('page-class')">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Periksa kembali data berikut:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">CV Nadia Karya Mandiri · Operasional Tambang | Keuangan | Logistik · Invoice komersial</footer>
</body>
</html>
