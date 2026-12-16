@extends('layouts.app')

@section('title', 'Ringkasan')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">DASHBOARD</p>
            <h1>Ringkasan inventaris</h1>
            <p class="page-subtitle">Pantau aset kantor dan kondisi persediaan Anda.</p>
        </div>
        <a class="button button-primary" href="{{ route('inventory.create') }}"><span>＋</span> Tambah barang</a>
    </section>

    <section class="stats-grid" aria-label="Statistik inventaris">
        <article class="stat-card">
            <div class="stat-icon icon-violet">▤</div>
            <p class="stat-label">Jenis barang</p>
            <div class="stat-value">{{ number_format($itemCount, 0, ',', '.') }}</div>
            <p class="stat-hint">item terdaftar</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-blue">▦</div>
            <p class="stat-label">Total unit</p>
            <div class="stat-value">{{ number_format($unitCount, 0, ',', '.') }}</div>
            <p class="stat-hint">unit barang tersedia</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-amber">⌁</div>
            <p class="stat-label">Stok menipis</p>
            <div class="stat-value">{{ number_format($lowStockCount, 0, ',', '.') }}</div>
            <p class="stat-hint">jenis barang ≤ 3 unit</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-green">◈</div>
            <p class="stat-label">Kategori</p>
            <div class="stat-value">{{ number_format($categoryCount, 0, ',', '.') }}</div>
            <p class="stat-hint">kategori barang</p>
        </article>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Barang terbaru</h2>
                <p>Daftar barang yang terakhir diperbarui.</p>
            </div>
            <a class="text-link" href="{{ route('inventory.index') }}">Lihat semua <span>→</span></a>
        </div>
        @if ($latestItems->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>Belum ada barang inventaris</h3>
                <p>Mulai dengan menambahkan aset pertama ke dalam daftar.</p>
                <a class="button button-primary" href="{{ route('inventory.create') }}">Tambah barang</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Nama barang</th><th>Kode</th><th>Kategori</th><th>Lokasi</th><th>Jumlah</th><th>Kondisi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($latestItems as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td>{{ number_format($item->quantity, 0, ',', '.') }} unit</td>
                                <td><span @class(['status-badge', 'status-good' => $item->condition === 'baik', 'status-warning' => $item->condition === 'perlu_perbaikan', 'status-bad' => $item->condition === 'rusak'])>{{ \App\Models\InventoryItem::CONDITIONS[$item->condition] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
