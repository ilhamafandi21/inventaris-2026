@extends('layouts.app')

@section('title', 'Ubah barang')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">DATA INVENTARIS</a> / UBAH</p>
            <h1>Ubah barang</h1>
            <p class="page-subtitle">Perbarui informasi {{ $item->name }}.</p>
        </div>
    </section>
    @include('inventory._form')
@endsection
