@extends('layouts.auth')

@section('title', 'Masuk administrator')

@section('content')
    <p class="eyebrow">AKSES ADMINISTRATOR</p>
    <h1>Selamat datang kembali</h1>
    <p class="auth-description">Masuk untuk melanjutkan pengelolaan inventaris kantor.</p>

    <form class="auth-form" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label class="remember-field">
            <input type="checkbox" name="remember" value="1">
            <span>Ingat saya</span>
        </label>
        <button class="button button-primary auth-submit" type="submit">Masuk</button>
    </form>
@endsection
