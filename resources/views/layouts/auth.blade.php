<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('Office Inventory') }}</title>
    <script>
        const savedTheme = localStorage.getItem('inventaris-theme');
        const systemPrefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset.theme = savedTheme || (systemPrefersDark ? 'dark' : 'light');
    </script>
    <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="auth-preferences">@include('partials.preferences')</div>
        <a class="brand auth-brand" href="{{ route('home') }}">
            <span class="brand-mark">I</span>
            <span><strong>{{ __('Office Inventory') }}</strong><small>{{ __('Office asset management') }}</small></span>
        </a>

        @if (session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error" role="alert">
                <strong>{{ $errors->first() }}</strong>
            </div>
        @endif

        @yield('content')
    </main>
    <script src="{{ asset('js/preferences.js') }}" defer></script>
</body>
</html>
