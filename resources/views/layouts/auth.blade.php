<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand auth-brand" href="{{ route('home') }}">
            <span class="brand-mark">I</span>
            <span><strong>Inventaris</strong><small>Manajemen aset kantor</small></span>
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
</body>
</html>
