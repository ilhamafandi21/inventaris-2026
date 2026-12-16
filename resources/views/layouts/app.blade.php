<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">I</span>
                <span><strong>Inventaris</strong><small>Manajemen aset kantor</small></span>
            </a>

            <p class="nav-caption">MENU UTAMA</p>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                    <span class="nav-icon">⌂</span> Ringkasan
                </a>
                <a href="{{ route('inventory.index') }}" @class(['nav-link', 'active' => request()->routeIs('inventory.*')])>
                    <span class="nav-icon">▤</span> Data inventaris
                </a>
            </nav>

            <div class="sidebar-note">
                <span class="note-icon">✓</span>
                <strong>Data tersimpan rapi</strong>
                <p>Kelola aset dan pantau kondisi barang kantor dalam satu tempat.</p>
            </div>
            <div class="sidebar-footer">Sistem Inventaris <span>v1.0</span></div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow">RUANG KERJA / {{ request()->routeIs('dashboard') ? 'RINGKASAN' : 'INVENTARIS' }}</p>
                    <span class="topbar-label">Pengelolaan aset perkantoran</span>
                </div>
                <div class="topbar-actions">
                    <span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Keluar</button>
                    </form>
                </div>
            </header>

            @if (session('success'))
                <div class="alert-success" role="status">
                    <span>✓</span> {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-error" role="alert">
                    <strong>Periksa kembali data yang dimasukkan.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

            <footer class="page-footer">© {{ now()->year }} Inventaris Kantor <span>·</span> Dibuat untuk pengelolaan aset yang lebih baik</footer>
        </main>
    </div>
</body>
</html>
