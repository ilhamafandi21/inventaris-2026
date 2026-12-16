@extends('layouts.auth')

@section('title', 'Buat administrator')

@section('content')
    <p class="eyebrow">PENYIAPAN AWAL</p>
    <h1>Buat akun administrator</h1>
    <p class="auth-description">Akun ini menjadi administrator pertama dan satu-satunya yang dapat mengakses inventaris.</p>

    <form class="auth-form" method="POST" action="{{ route('setup.store') }}">
        @csrf
        <div class="form-field">
            <label for="name">Nama administrator</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="120" required autofocus>
        </div>
        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
            <small>Gunakan minimal 12 karakter.</small>
        </div>
        <div class="form-field">
            <label for="password_confirmation">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        </div>
        <button class="button button-primary auth-submit" type="submit">Buat akun dan lanjutkan</button>
    </form>
    <p class="auth-footnote">Migrasi database dijalankan otomatis saat aplikasi pertama kali dibuka.</p>
@endsection
