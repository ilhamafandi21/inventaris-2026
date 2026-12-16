@extends('layouts.app')

@section('title', __('Overview'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('DASHBOARD') }}</p>
            <h1>{{ __('Inventory overview') }}</h1>
            <p class="page-subtitle">{{ __('Monitor your office assets and stock condition.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('stock.in.create') }}">{{ __('Stock in') }}</a>
            <a class="button button-secondary" href="{{ route('stock.out.create') }}">{{ __('Stock out') }}</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="{{ __('Inventory statistics') }}">
        <article class="stat-card">
            <div class="stat-icon icon-violet">▤</div>
            <p class="stat-label">{{ __('Item types') }}</p>
            <div class="stat-value">{{ number_format($itemCount, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</div>
            <p class="stat-hint">{{ __('Registered items') }}</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-blue">▦</div>
            <p class="stat-label">{{ __('Total units') }}</p>
            <div class="stat-value">{{ number_format($unitCount, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</div>
            <p class="stat-hint">{{ __('Units available') }}</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-amber">⌁</div>
            <p class="stat-label">{{ __('Low stock') }}</p>
            <div class="stat-value">{{ number_format($lowStockCount, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</div>
            <p class="stat-hint">{{ __('Item types with 3 units or fewer') }}</p>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-green">◈</div>
            <p class="stat-label">{{ __('Categories') }}</p>
            <div class="stat-value">{{ number_format($categoryCount, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</div>
            <p class="stat-hint">{{ __('Item categories') }}</p>
        </article>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>{{ __('Recent items') }}</h2>
                <p>{{ __('Recently updated inventory items.') }}</p>
            </div>
            <a class="text-link" href="{{ route('inventory.index') }}">{{ __('View all') }} <span>→</span></a>
        </div>
        @if ($latestItems->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>{{ __('No inventory items yet') }}</h3>
                <p>{{ __('Record incoming stock to get started.') }}</p>
                <a class="button button-primary" href="{{ route('stock.in.create') }}">{{ __('Stock in') }}</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>{{ __('Item name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Category') }}</th><th>{{ __('Location') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Condition') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($latestItems as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td>{{ number_format($item->quantity, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }} {{ $item->quantity === 1 ? __('unit') : __('units') }}</td>
                                <td><span @class(['status-badge', 'status-good' => $item->condition === 'baik', 'status-warning' => $item->condition === 'perlu_perbaikan', 'status-bad' => $item->condition === 'rusak'])>{{ __(\App\Models\InventoryItem::CONDITIONS[$item->condition]) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
