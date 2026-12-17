<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CleanWash') · CleanWash Laundry System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cleanwash.css') }}?v={{ filemtime(public_path('css/cleanwash.css')) }}">
</head>
@php
    $u = auth()->user();
    $menu = [
        ['dashboard', 'Beranda', ['FO', 'PRODUKSI', 'KURIR'], 'dashboard'],
        ['transaksi.index', 'Transaksi', ['FO'], 'transaksi.*'],
        ['pelanggan.index', 'Pelanggan', ['FO'], 'pelanggan.*'],
        ['layanan.index', 'Layanan', ['FO'], 'layanan.*'],
        ['voucher.index', 'Voucher', ['FO'], 'voucher.*'],
        ['produksi.index', 'Produksi', ['PRODUKSI'], 'produksi.*'],
        ['pengantaran.index', 'Pengantaran', ['KURIR'], 'pengantaran.*'],
        ['pengguna.index', 'Pengguna', ['SUPERADMIN'], 'pengguna.*'],
    ];
@endphp
<body class="role-{{ strtolower((string) $u->peran) }}">
<aside class="sidebar no-print" id="sidebar">
    <a href="{{ route('dashboard') }}" class="brand"><svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="16" fill="#ffffff"/><path d="M16 6c-4 6-7 9-7 13a7 7 0 0014 0c0-4-3-7-7-13z" fill="#2563eb"/></svg>CleanWash</a>
    <div class="role-chip">{{ $u->labelPeran() }}</div>
    <div class="menu-label">MENU UTAMA</div>
    <nav class="side-nav" aria-label="Menu utama">
        @foreach ($menu as [$rute, $label, $peran, $pola])
            @if ($u->adalah(...$peran))
                <a href="{{ route($rute) }}" @if(request()->routeIs($pola)) aria-current="page" @endif>{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    <div class="side-note">Sistem informasi operasional laundry</div>
</aside>
<div class="workspace">
<header class="app-header no-print">
    <button type="button" class="btn btn-soft menu-toggle" aria-controls="sidebar" aria-expanded="false" onclick="const open=document.body.classList.toggle('menu-open');this.setAttribute('aria-expanded',open)">☰ Menu</button>
    <span class="header-title">@yield('title', 'Beranda')</span>
    <div class="akun">
        <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</div>
        <div class="nama">{{ $u->name }}<small>{{ $u->labelPeran() }}</small></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="keluar">Keluar</button></form>
    </div>
</header>

<main class="wrap">
    @if (session('ok'))
        <div class="notif ok" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><polyline points="20 6 9 17 4 12"/></svg>
            <div>{{ session('ok') }}</div>
        </div>
    @endif
    @if ($errors->any())
        <div class="notif err" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
                @foreach ($errors->all() as $e)
                    <div>{{ $e }}</div>
                @endforeach
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    CleanWash &copy; {{ date('Y') }} · Sistem Informasi Operasional & Manajemen Laundry
</footer>

</div>
@stack('scripts')
</body>
</html>
