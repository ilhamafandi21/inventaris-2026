@extends('layouts.app')

@section('title', __('Add category'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('categories.index') }}">{{ __('CATEGORIES') }}</a> / {{ __('ADD CATEGORY') }}</p>
            <h1>{{ __('Add category') }}</h1>
            <p class="page-subtitle">{{ __('Create a category that can be selected for inventory items.') }}</p>
        </div>
    </section>
    @include('categories._form')
@endsection
