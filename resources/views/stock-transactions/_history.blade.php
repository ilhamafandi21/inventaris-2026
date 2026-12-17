<section class="panel stock-history-panel">
    <div class="panel-heading">
        <div>
            <h2>{{ $historyTitle }}</h2>
            <p>{{ __('Total recorded transactions: :count.', ['count' => $history->total()]) }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('stock.movements.pdf', ['direction' => $direction] + $filters) }}">{{ __('Download PDF') }}</a>
            <a class="button button-primary" href="{{ route('stock.movements.excel', ['direction' => $direction] + $filters) }}">{{ __('Download Excel') }}</a>
        </div>
    </div>

    <form class="history-filter" method="GET" action="{{ $direction === 'in' ? route('stock.in.create') : route('stock.out.create') }}">
        <label class="search-field">
            <span aria-hidden="true">⌕</span>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search item, code, location, notes, or administrator...') }}" aria-label="{{ __('Search') }}">
        </label>
        <select name="category" aria-label="{{ __('Filter by category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($historyCategories as $category)
                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <input type="search" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="{{ __('Filter by location') }}" aria-label="{{ __('Filter by location') }}">
        <label class="history-date">
            {{ __('Date from') }}
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
        </label>
        <label class="history-date">
            {{ __('Date to') }}
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
        </label>
        <div class="history-filter-actions">
            <button class="button button-primary" type="submit">{{ __('Apply filters') }}</button>
            <a class="button button-secondary" href="{{ $direction === 'in' ? route('stock.in.create') : route('stock.out.create') }}">{{ __('Clear filters') }}</a>
        </div>
    </form>

    @if ($history->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">↕</div>
            <h3>{{ __('No stock movements yet') }}</h3>
            <p>{{ __('Stock movements will appear here after they are recorded.') }}</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        @if ($showOutgoingDetails)
                            <th>{{ __('Invoice number') }}</th>
                            <th>{{ __('Destination') }}</th>
                        @endif
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Location') }}</th>
                        <th>{{ __('Quantity') }}</th>
                        <th>{{ __('Notes') }}</th>
                        <th>{{ __('Recorded by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $transaction)
                        <tr>
                            <td>{{ ($transaction->transaction_date ?? $transaction->created_at)->translatedFormat('d M Y H:i') }}</td>
                            @if ($showOutgoingDetails)
                                <td>{{ $transaction->invoice_number ?: '—' }}</td>
                                <td>{{ $transaction->destination ?: '—' }}</td>
                            @endif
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
                            <td>{{ $transaction->notes ?: '—' }}</td>
                            <td>{{ $transaction->user?->name ?? __('Administrator') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())
            <div class="pagination-wrap">{{ $history->links() }}</div>
        @endif
    @endif
</section>
