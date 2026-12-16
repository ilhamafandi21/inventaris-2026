<section class="panel stock-history-panel">
    <div class="panel-heading">
        <div>
            <h2>{{ $historyTitle }}</h2>
            <p>{{ __('Total recorded transactions: :count.', ['count' => $history->total()]) }}</p>
        </div>
    </div>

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
