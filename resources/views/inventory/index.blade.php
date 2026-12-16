@extends('layouts.app')

@section('title', __('Inventory'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('ASSET MANAGEMENT') }}</p>
            <h1>{{ __('Inventory') }}</h1>
            <p class="page-subtitle">{{ __('Manage office items, quantities, locations, and condition.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('inventory.create') }}"><span>＋</span> {{ __('Add item') }}</a>
    </section>

    <section class="panel">
        <form class="filter-bar" method="GET" action="{{ route('inventory.index') }}">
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
            <select name="condition" aria-label="{{ __('Filter by condition') }}">
                <option value="">{{ __('All conditions') }}</option>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['condition'] ?? '') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">{{ __('Apply') }}</button>
            @if (count(array_filter($filters)))
                <a class="clear-link" href="{{ route('inventory.index') }}">{{ __('Reset') }}</a>
            @endif
        </form>

        <div class="table-summary">
            <span>{{ __('Showing') }} <strong>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</strong> {{ __('of') }} <strong>{{ $items->total() }}</strong> {{ __('items') }}</span>
        </div>
        @if ($items->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">⌕</div>
                <h3>{{ count(array_filter($filters)) ? __('No items found') : __('No inventory items yet') }}</h3>
                <p>{{ count(array_filter($filters)) ? __('Try changing your search or filters.') : __('Add your first item to start managing inventory.') }}</p>
                @if (!count(array_filter($filters)))
                    <a class="button button-primary" href="{{ route('inventory.create') }}">{{ __('Add item') }}</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>{{ __('Item name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Category') }}</th><th>{{ __('Location') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Condition') }}</th><th class="actions-heading">{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong>@if ($item->purchase_date)<small class="cell-subtitle">{{ __('Purchased') }} {{ $item->purchase_date->format('d/m/Y') }}</small>@endif</td>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td><span @class(['quantity', 'quantity-low' => $item->quantity <= 3])>{{ number_format($item->quantity, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }} {{ $item->quantity === 1 ? __('unit') : __('units') }}</span></td>
                                <td><span @class(['status-badge', 'status-good' => $item->condition === 'baik', 'status-warning' => $item->condition === 'perlu_perbaikan', 'status-bad' => $item->condition === 'rusak'])>{{ __($conditions[$item->condition]) }}</span></td>
                                <td class="row-actions">
                                    <a class="action-link" href="{{ route('inventory.edit', $item) }}">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirm(@js(__('Delete :item from inventory?', ['item' => $item->name])))">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-link action-danger" type="submit">{{ __('Delete') }}</button>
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
