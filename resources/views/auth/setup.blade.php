@extends('layouts.auth')

@section('title', __('Create administrator'))

@section('content')
    <p class="eyebrow">{{ __('INITIAL SETUP') }}</p>
    <h1>{{ __('Create administrator account') }}</h1>
    <p class="auth-description">{{ __('This will be the first and only administrator account with access to the inventory.') }}</p>

    <form class="auth-form" method="POST" action="{{ route('setup.store') }}">
        @csrf
        <div class="form-field">
            <label for="name">{{ __('Administrator name') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="120" required autofocus>
        </div>
        <div class="form-field">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
        </div>
        <div class="form-field">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
            <small>{{ __('Use at least 12 characters.') }}</small>
        </div>
        <div class="form-field">
            <label for="password_confirmation">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        </div>
        <button class="button button-primary auth-submit" type="submit">{{ __('Create account and continue') }}</button>
    </form>
    <p class="auth-footnote">{{ __('Database migrations run automatically the first time the application is opened.') }}</p>
@endsection
