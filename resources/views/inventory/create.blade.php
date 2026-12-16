@extends('layouts.app')

@section('title', 'Tambah barang')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">DATA INVENTARIS</a> / TAMBAH</p>
            <h1>Tambah barang</h1>
            <p class="page-subtitle">Lengkapi informasi barang yang akan dicatat.</p>
        </div>
    </section>
    @include('inventory._form')
@endsection
