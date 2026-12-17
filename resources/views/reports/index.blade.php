@extends('layouts.app')

@section('title', __('Reports'))

@section('content')
    @php($hasFilters = count(array_filter($filters, fn ($value) => $value !== null && $value !== '')) > 0)

    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('ASSET MANAGEMENT') }}</p>
            <h1>{{ __('Inventory report') }}</h1>
            <p class="page-subtitle">{{ __('Report all registered items and current stock using the selected filters.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('reports.pdf', $filters) }}">{{ __('Download PDF') }}</a>
            <a class="button button-primary" href="{{ route('reports.excel', $filters) }}">{{ __('Download Excel') }}</a>
        </div>
    </section>

    <section class="panel">
        <form class="history-filter" method="GET" action="{{ route('reports.index') }}">
            @foreach ($movementFilters as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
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
                <a class="button button-secondary" href="{{ route('reports.index') }}">{{ __('Clear filters') }}</a>
            </div>
        </form>

        <div class="table-summary">
            <span>{{ __('Showing') }} <strong>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</strong> {{ __('of') }} <strong>{{ $items->total() }}</strong> {{ __('items') }}</span>
        </div>

        @if ($items->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>{{ $hasFilters ? __('No items found') : __('No inventory items yet') }}</h3>
                <p>{{ $hasFilters ? __('Try changing your search or filters.') : __('Report will show items after they are registered.') }}</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Item name') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Quantity') }}</th>
                            <th>{{ __('Condition') }}</th>
                            <th>{{ __('Purchased') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td><span class="code-chip">{{ $item->code }}</span></td>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->location }}</td>
                                <td>{{ number_format($item->quantity, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</td>
                                <td>{{ __($conditions[$item->condition]) }}</td>
                                <td>{{ $item->purchase_date?->translatedFormat('d M Y') ?? '—' }}</td>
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

    @include('reports._stock-movements')
@endsection
