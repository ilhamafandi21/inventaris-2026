@extends('layouts.app')

@section('title', __('Edit category'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('categories.index') }}">{{ __('CATEGORIES') }}</a> / {{ __('EDIT CATEGORY') }}</p>
            <h1>{{ __('Edit category') }}</h1>
            <p class="page-subtitle">{{ __('Update the category name. Existing items will be updated too.') }}</p>
        </div>
    </section>
    @include('categories._form')
@endsection
