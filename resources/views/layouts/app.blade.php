<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · NKM Invoice</title>
    @include('partials.theme-init')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="app-body @yield('body-class')">
<div class="app-layout">
    <button class="sidebar-overlay" type="button" aria-label="Tutup menu" data-sidebar-close hidden></button>
    <aside id="app-sidebar" class="site-sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="NKM Invoice, beranda">
            <img class="brand-mark" src="{{ asset('images/nkm-logo-mark.png') }}" alt="">
            <span><strong>NKM</strong><small>INVOICE OFFICE</small></span>
        </a>
        <p class="sidebar-label">MENU UTAMA</p>
        <nav class="primary-nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">⌂</span>Beranda</a>
            <a href="{{ route('invoices.index') }}" @if (request()->routeIs('invoices.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▤</span>Invoice</a>
            @if (auth()->user()->isAdmin())
                <p class="sidebar-label sidebar-label-spaced">PENGELOLAAN</p>
                <a href="{{ route('admin.company.edit') }}" @if (request()->routeIs('admin.company.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▧</span>Profil perusahaan</a>
                <a href="{{ route('admin.change-requests.index') }}" @if (request()->routeIs('admin.change-requests.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">✓</span>Persetujuan</a>
            @endif
        </nav>
        <div class="sidebar-account">
            <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="account-details"><strong>{{ auth()->user()->name }}</strong><small>Admin NKM</small><a class="account-password-link" href="{{ route('admin.password.edit') }}">Ubah kata sandi</a></span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit" aria-label="Keluar dari aplikasi" title="Keluar">↗</button></form>
        </div>
    </aside>
    <div class="app-main">
        <header class="site-header">
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="app-sidebar" data-sidebar-toggle><span aria-hidden="true">☰</span><span class="sr-only">Buka menu</span></button>
            <div class="topbar-title"><span>CV NADIA KARYA MANDIRI</span><strong>@yield('title', 'Beranda')</strong></div>
            <div class="topbar-actions">
                @yield('header-actions')
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Aktifkan mode malam">
                    <span class="theme-toggle-icon" data-theme-toggle-icon aria-hidden="true">☾</span>
                    <span class="theme-toggle-label" data-theme-toggle-label>Mode malam</span>
                </button>
            </div>
            @unless (request()->routeIs('invoices.create', 'invoices.edit', 'dashboard', 'invoices.index'))
                <a class="button button-primary topbar-create" href="{{ route('invoices.create') }}"><span aria-hidden="true">＋</span> Buat invoice</a>
            @endunless
        </header>
        <main class="page-shell @yield('page-class')">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
        <footer class="site-footer">CV Nadia Karya Mandiri <span aria-hidden="true">·</span> Operasional Tambang, Keuangan, dan Logistik</footer>
    </div>
</div>
<script>
    (() => {
        const sidebar = document.getElementById('app-sidebar');
        const toggle = document.querySelector('[data-sidebar-toggle]');
        const close = document.querySelector('[data-sidebar-close]');
        const setSidebarOpen = (isOpen) => {
            sidebar.classList.toggle('is-open', isOpen);
            close.hidden = !isOpen;
            toggle.setAttribute('aria-expanded', String(isOpen));
            if (!isOpen) {
                toggle.focus();
            }
        };
        toggle.addEventListener('click', () => setSidebarOpen(!sidebar.classList.contains('is-open')));
        close.addEventListener('click', () => setSidebarOpen(false));
        const themeToggle = document.querySelector('[data-theme-toggle]');
        const setTheme = (theme, persist = false) => {
            const isDark = theme === 'dark';
            document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
            themeToggle.setAttribute('aria-pressed', String(isDark));
            themeToggle.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode malam');
            themeToggle.querySelector('[data-theme-toggle-icon]').textContent = isDark ? '☼' : '☾';
            themeToggle.querySelector('[data-theme-toggle-label]').textContent = isDark ? 'dark' : 'light';

            if (persist) {
                localStorage.setItem('nkm-invoice-theme', isDark ? 'dark' : 'light');
            }
        };
        setTheme(document.documentElement.dataset.theme);
        themeToggle.addEventListener('click', () => {
            setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark', true);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebarOpen(false);
            }
        });
    })();
</script>
</body>
</html>
