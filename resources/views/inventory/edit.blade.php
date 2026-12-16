@extends('layouts.app')

@section('title', __('Edit item'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">{{ __('INVENTORY') }}</a> / {{ __('EDIT ITEM') }}</p>
            <h1>{{ __('Edit item') }}</h1>
            <p class="page-subtitle">{{ __('Update the details for :item.', ['item' => $item->name]) }}</p>
        </div>
    </section>
    @include('inventory._form')
@endsection
