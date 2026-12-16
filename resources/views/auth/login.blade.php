@extends('layouts.auth')

@section('title', __('Administrator login'))

@section('content')
    <p class="eyebrow">{{ __('ADMINISTRATOR ACCESS') }}</p>
    <h1>{{ __('Welcome back') }}</h1>
    <p class="auth-description">{{ __('Sign in to continue managing office inventory.') }}</p>

    <form class="auth-form" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="form-field">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-field">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label class="remember-field">
            <input type="checkbox" name="remember" value="1">
            <span>{{ __('Remember me') }}</span>
        </label>
        <button class="button button-primary auth-submit" type="submit">{{ __('Sign in') }}</button>
    </form>
@endsection
