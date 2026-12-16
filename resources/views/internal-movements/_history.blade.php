<section class="panel stock-history-panel">
    <div class="panel-heading">
        <div>
            <h2>{{ __('Internal movement history') }}</h2>
            <p>{{ __('Total recorded movements: :count.', ['count' => $movements->total()]) }}</p>
        </div>
    </div>

    @if ($movements->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">⇄</div>
            <h3>{{ __('No internal movements yet') }}</h3>
            <p>{{ __('Internal moves will appear here after they are recorded.') }}</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('From location') }}</th>
                        <th>{{ __('To location') }}</th>
                        <th>{{ __('Quantity (unchanged)') }}</th>
                        <th>{{ __('Notes') }}</th>
                        <th>{{ __('Recorded by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <strong>{{ $movement->item_name }}</strong>
                                <small class="cell-subtitle">{{ $movement->item_code }}</small>
                            </td>
                            <td>{{ $movement->from_location }}</td>
                            <td>{{ $movement->to_location }}</td>
                            <td>{{ number_format($movement->quantity_snapshot, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</td>
                            <td>{{ $movement->notes ?: '—' }}</td>
                            <td>{{ $movement->user?->name ?? __('Administrator') }}</td>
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
