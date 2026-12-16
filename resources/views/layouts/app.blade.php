<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) · {{ __('Office Inventory') }}</title>
    <script>
        const savedTheme = localStorage.getItem('inventaris-theme');
        const systemPrefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset.theme = savedTheme || (systemPrefersDark ? 'dark' : 'light');
    </script>
    <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">I</span>
                <span><strong>Inventaris</strong><small>Manajemen aset kantor</small></span>
            </a>

            <p class="nav-caption">{{ __('MAIN MENU') }}</p>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                    <span class="nav-icon">⌂</span> {{ __('Overview') }}
                </a>
                <a href="{{ route('inventory.index') }}" @class(['nav-link', 'active' => request()->routeIs('inventory.*')])>
                    <span class="nav-icon">▤</span> {{ __('Inventory') }}
                </a>
                <a href="{{ route('internal-movements.index') }}" @class(['nav-link', 'active' => request()->routeIs('internal-movements.*')])>
                    <span class="nav-icon">⇄</span> {{ __('Internal movement') }}
                </a>
                <a href="{{ route('reports.index') }}" @class(['nav-link', 'active' => request()->routeIs('reports.*')])>
                    <span class="nav-icon">▥</span> {{ __('Reports') }}
                </a>
                <a href="{{ route('stock.in.create') }}" @class(['nav-link', 'active' => request()->routeIs('stock.in.*')])>
                    <span class="nav-icon">↘</span> {{ __('Stock in') }}
                </a>
                <a href="{{ route('stock.out.create') }}" @class(['nav-link', 'active' => request()->routeIs('stock.out.*')])>
                    <span class="nav-icon">↗</span> {{ __('Stock out') }}
                </a>
                <a href="{{ route('categories.index') }}" @class(['nav-link', 'active' => request()->routeIs('categories.*')])>
                    <span class="nav-icon">◈</span> {{ __('Categories') }}
                </a>
            </nav>

            <div class="sidebar-note">
                <span class="note-icon">✓</span>
                <strong>{{ __('Your data, organized') }}</strong>
                <p>{{ __('Manage assets and track office equipment in one place.') }}</p>
            </div>
            <div class="sidebar-footer">{{ __('Inventory system') }} <span>v1.0</span></div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow">{{ __('WORKSPACE') }} / {{ request()->routeIs('dashboard') ? __('OVERVIEW') : (request()->routeIs('categories.*') ? __('CATEGORIES') : (request()->routeIs('reports.*') ? __('REPORTS') : (request()->routeIs('internal-movements.*') ? __('INTERNAL MOVEMENTS') : __('INVENTORY')))) }}</p>
                    <span class="topbar-label">{{ __('Office asset management') }}</span>
                </div>
                <div class="topbar-actions">
                    @include('partials.preferences')
                    <span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">{{ __('Log out') }}</button>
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
                    <strong>{{ __('Please review the information you entered.') }}</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

            <footer class="page-footer">© {{ now()->year }} {{ __('Office Inventory') }} <span>·</span> {{ __('Built for better asset management.') }}</footer>
        </main>
    </div>
    <script src="{{ asset('js/preferences.js') }}" defer></script>
</body>
</html>
