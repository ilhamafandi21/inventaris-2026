@extends('layouts.app')

@section('title', __('Inventory'))

@section('content')
    @php($hasFilters = count(array_filter($filters, fn ($value) => $value !== null && $value !== '')) > 0)

    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('ASSET MANAGEMENT') }}</p>
            <h1>{{ __('Inventory') }}</h1>
            <p class="page-subtitle">{{ __('Browse all registered office items and their current stock.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('reports.index') }}">{{ __('Reports') }}</a>
        </div>
    </section>

    <section class="panel">
        <form class="history-filter" method="GET" action="{{ route('inventory.index') }}">
            <label class="search-field">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search name, code, category, or location...') }}" aria-label="{{ __('Search inventory') }}">
            </label>
            <select name="category" aria-label="{{ __('Filter by category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <input type="search" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="{{ __('Filter by location') }}" aria-label="{{ __('Filter by location') }}">
            <select name="condition" aria-label="{{ __('Filter by condition') }}">
                <option value="">{{ __('All conditions') }}</option>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['condition'] ?? '') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <div class="history-filter-actions">
                <button class="button button-primary" type="submit">{{ __('Apply filters') }}</button>
                <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Clear filters') }}</a>
            </div>
        </form>

        <div class="table-summary inventory-selection-actions">
            <span>{{ __('Showing') }} <strong>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</strong> {{ __('items') }}</span>
            @if ($items->isNotEmpty())
                <form id="bulk-delete-form" method="POST" action="{{ route('inventory.bulk-destroy') }}" data-bulk-delete-form onsubmit="return confirm(@js(__('Delete the selected items from inventory?')))">
                    @csrf
                    @method('DELETE')
                    <button class="button button-secondary action-danger" type="submit" data-bulk-delete-button>{{ __('Delete selected') }}</button>
                </form>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>{{ $hasFilters ? __('No items found') : __('No inventory items yet') }}</h3>
                <p>{{ $hasFilters ? __('Try changing your search or filters.') : __('Record incoming stock to get started.') }}</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox" data-bulk-select-all form="bulk-delete-form" aria-label="{{ __('Select all items on this page') }}">
                            </th>
                            <th>{{ __('No.') }}</th>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Item name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Quantity') }}</th>
                            <th>{{ __('Condition') }}</th>
                            <th>{{ __('Purchased') }}</th>
                            <th class="actions-heading">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>
                                    <input type="checkbox" name="item_ids[]" value="{{ $item->id }}" data-bulk-delete-item form="bulk-delete-form" aria-label="{{ __('Select :item', ['item' => $item->name]) }}">
                                </td>
                                <td>{{ ($items->firstItem() ?? 1) + $loop->index }}</td>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td>{{ number_format($item->quantity, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</td>
                                <td>
                                    <span @class([
                                        'status-badge',
                                        'status-good' => $item->condition === 'baik',
                                        'status-warning' => $item->condition === 'perlu_perbaikan',
                                        'status-bad' => $item->condition === 'rusak',
                                    ])>{{ __($conditions[$item->condition]) }}</span>
                                </td>
                                <td>{{ $item->purchase_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a class="action-link" href="{{ route('inventory.edit', $item) }}">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirm(@js(__('Delete :item from inventory?', ['item' => $item->name])))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="action-link action-danger" type="submit">{{ __('Delete') }}</button>
                                        </form>
                                    </div>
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
