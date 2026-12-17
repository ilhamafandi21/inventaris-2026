<section class="panel stock-history-panel">
    <div class="panel-heading">
        <div>
            <h2>{{ __('Stock movement report') }}</h2>
            <p>{{ __('Total recorded transactions: :count.', ['count' => $movements->total()]) }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('stock.movements.pdf', [
                'direction' => $movementFilters['movement_direction'] ?? 'all',
                'search' => $movementFilters['movement_search'] ?? null,
                'category' => $movementFilters['movement_category'] ?? null,
                'location' => $movementFilters['movement_location'] ?? null,
                'date_from' => $movementFilters['movement_date_from'] ?? null,
                'date_to' => $movementFilters['movement_date_to'] ?? null,
            ]) }}">{{ __('Download PDF') }}</a>
            <a class="button button-primary" href="{{ route('stock.movements.excel', [
                'direction' => $movementFilters['movement_direction'] ?? 'all',
                'search' => $movementFilters['movement_search'] ?? null,
                'category' => $movementFilters['movement_category'] ?? null,
                'location' => $movementFilters['movement_location'] ?? null,
                'date_from' => $movementFilters['movement_date_from'] ?? null,
                'date_to' => $movementFilters['movement_date_to'] ?? null,
            ]) }}">{{ __('Download Excel') }}</a>
        </div>
    </div>

    <form class="history-filter" method="GET" action="{{ route('reports.index') }}">
        @foreach ($filters as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <label class="search-field">
            <span aria-hidden="true">⌕</span>
            <input type="search" name="movement_search" value="{{ $movementFilters['movement_search'] ?? '' }}" placeholder="{{ __('Search item, code, location, notes, or administrator...') }}" aria-label="{{ __('Search') }}">
        </label>
        <select name="movement_direction" aria-label="{{ __('Filter by movement') }}">
            <option value="all" @selected(($movementFilters['movement_direction'] ?? 'all') === 'all')>{{ __('All movements') }}</option>
            @foreach ($movementDirections as $value => $label)
                <option value="{{ $value }}" @selected(($movementFilters['movement_direction'] ?? '') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <select name="movement_category" aria-label="{{ __('Filter by category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($movementCategories as $category)
                <option value="{{ $category }}" @selected(($movementFilters['movement_category'] ?? '') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <input type="search" name="movement_location" value="{{ $movementFilters['movement_location'] ?? '' }}" placeholder="{{ __('Filter by location') }}" aria-label="{{ __('Filter by location') }}">
        <label class="history-date">
            {{ __('Date from') }}
            <input type="date" name="movement_date_from" value="{{ $movementFilters['movement_date_from'] ?? '' }}">
        </label>
        <label class="history-date">
            {{ __('Date to') }}
            <input type="date" name="movement_date_to" value="{{ $movementFilters['movement_date_to'] ?? '' }}">
        </label>
        <div class="history-filter-actions">
            <button class="button button-primary" type="submit">{{ __('Apply filters') }}</button>
            <a class="button button-secondary" href="{{ route('reports.index', $filters) }}">{{ __('Clear filters') }}</a>
        </div>
    </form>

    @if ($movements->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">↕</div>
            <h3>{{ __('No transactions found') }}</h3>
            <p>{{ __('Try changing your search or filters.') }}</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Movement') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Location') }}</th>
                        <th>{{ __('Quantity') }}</th>
                        <th>{{ __('Invoice number') }}</th>
                        <th>{{ __('Destination') }}</th>
                        <th>{{ __('Notes') }}</th>
                        <th>{{ __('Recorded by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($movements as $transaction)
                        <tr>
                            <td>{{ ($transaction->transaction_date ?? $transaction->created_at)->translatedFormat('d M Y H:i') }}</td>
                            <td>{{ __($movementDirections[$transaction->direction]) }}</td>
                            <td>
                                <strong>{{ $transaction->item_name }}</strong>
                                <small class="cell-subtitle">{{ $transaction->item_code }}</small>
                                @if ($transaction->inventory_item_id === null)
                                    <small class="deleted-item-note">{{ __('Item deleted: :code', ['code' => $transaction->item_code]) }}</small>
                                @endif
                            </td>
                            <td>{{ $transaction->item_category ?: '—' }}</td>
                            <td>{{ $transaction->item_location ?: '—' }}</td>
                            <td>{{ number_format($transaction->quantity, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</td>
                            <td>{{ $transaction->invoice_number ?: '—' }}</td>
                            <td>{{ $transaction->destination ?: '—' }}</td>
                            <td>{{ $transaction->notes ?: '—' }}</td>
                            <td>{{ $transaction->user?->name ?? __('Administrator') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="pagination-wrap">{{ $movements->links() }}</div>
        @endif
    @endif
</section>
