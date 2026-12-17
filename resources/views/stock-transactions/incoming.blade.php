@extends('layouts.app')

@section('title', __('Stock in'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">{{ __('INVENTORY') }}</a> / {{ __('STOCK IN') }}</p>
            <h1>{{ __('Stock in') }}</h1>
            <p class="page-subtitle">{{ __('Add stock to an existing item or register a new item.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('stock.out.create') }}">{{ __('Stock out') }}</a>
        </div>
    </section>

    @if ($categories === [])
        <div class="alert-error" role="alert">
            {{ __('Add a category before registering a new item.') }}
            <a href="{{ route('categories.create') }}">{{ __('Add category') }}</a>
        </div>
    @endif

    @include('stock-transactions._incoming-form')
    @include('stock-transactions._history', [
        'historyTitle' => __('Incoming stock history'),
        'showOutgoingDetails' => false,
        'direction' => 'in',
    ])
@endsection
