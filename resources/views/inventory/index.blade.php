@extends('layouts.app')

@section('title', 'Data inventaris')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">PENGELOLAAN ASET</p>
            <h1>Data inventaris</h1>
            <p class="page-subtitle">Kelola barang, jumlah, lokasi, dan kondisi aset kantor.</p>
        </div>
        <a class="button button-primary" href="{{ route('inventory.create') }}"><span>＋</span> Tambah barang</a>
    </section>

    <section class="panel">
        <form class="filter-bar" method="GET" action="{{ route('inventory.index') }}">
            <label class="search-field">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, kode, kategori, atau lokasi..." aria-label="Cari inventaris">
            </label>
            <select name="category" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <select name="condition" aria-label="Filter kondisi">
                <option value="">Semua kondisi</option>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['condition'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Terapkan</button>
            @if (count(array_filter($filters)))
                <a class="clear-link" href="{{ route('inventory.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-summary">
            <span>Menampilkan <strong>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</strong> dari <strong>{{ $items->total() }}</strong> barang</span>
        </div>
        @if ($items->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">⌕</div>
                <h3>{{ count(array_filter($filters)) ? 'Barang tidak ditemukan' : 'Belum ada barang inventaris' }}</h3>
                <p>{{ count(array_filter($filters)) ? 'Coba ubah kata kunci atau filter pencarian.' : 'Tambahkan barang pertama untuk mulai mengelola inventaris.' }}</p>
                @if (!count(array_filter($filters)))
                    <a class="button button-primary" href="{{ route('inventory.create') }}">Tambah barang</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Nama barang</th><th>Kode</th><th>Kategori</th><th>Lokasi</th><th>Jumlah</th><th>Kondisi</th><th class="actions-heading">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong>@if ($item->purchase_date)<small class="cell-subtitle">Dibeli {{ $item->purchase_date->format('d/m/Y') }}</small>@endif</td>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td><span @class(['quantity', 'quantity-low' => $item->quantity <= 3])>{{ number_format($item->quantity, 0, ',', '.') }} unit</span></td>
                                <td><span @class(['status-badge', 'status-good' => $item->condition === 'baik', 'status-warning' => $item->condition === 'perlu_perbaikan', 'status-bad' => $item->condition === 'rusak'])>{{ $conditions[$item->condition] }}</span></td>
                                <td class="row-actions">
                                    <a class="action-link" href="{{ route('inventory.edit', $item) }}">Ubah</a>
                                    <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirm('Hapus barang {{ $item->name }} dari inventaris?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-link action-danger" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($items->hasPages())
                <div class="pagination-wrap">{{ $items->links() }}</div>
            @endif
        @endif
    </section>
@endsection
