@extends('layouts.app')

@section('title', __('Add item'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">{{ __('INVENTORY') }}</a> / {{ __('ADD ITEM') }}</p>
            <h1>{{ __('Add item') }}</h1>
            <p class="page-subtitle">{{ __('Enter the details for the item you want to record.') }}</p>
        </div>
    </section>
    @include('inventory._form')
@endsection
