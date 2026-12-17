<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Stock movement report') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #17251f; font-size: 9px; }
        h1 { margin: 0 0 6px; font-size: 18px; }
        p { margin: 0 0 5px; color: #56635c; }
        table { width: 100%; margin-top: 14px; border-collapse: collapse; }
        th, td { padding: 6px 5px; border: 1px solid #dfe5e1; text-align: left; }
        th { background: #e8f6ed; font-size: 8px; text-transform: uppercase; }
        td { font-size: 8px; }
    </style>
</head>
<body>
    <h1>{{ __('Stock movement report') }}</h1>
    <p>{{ __('Generated at') }}: {{ $generatedAt->format('Y-m-d H:i:s') }}</p>
    <p>{{ __('Filters') }}: {{ $filterSummary }}</p>

    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Movement') }}</th>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Item name') }}</th>
                <th>{{ __('Item status') }}</th>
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
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ ($transaction->transaction_date ?? $transaction->created_at)->format('Y-m-d H:i') }}</td>
                    <td>{{ __($directions[$transaction->direction]) }}</td>
                    <td>{{ $transaction->item_code }}</td>
                    <td>{{ $transaction->item_name }}</td>
                    <td>{{ $transaction->inventory_item_id === null ? __('Item deleted: :code', ['code' => $transaction->item_code]) : __('Active') }}</td>
                    <td>{{ $transaction->item_category ?: '—' }}</td>
                    <td>{{ $transaction->item_location ?: '—' }}</td>
                    <td>{{ $transaction->quantity }}</td>
                    <td>{{ $transaction->invoice_number ?: '—' }}</td>
                    <td>{{ $transaction->destination ?: '—' }}</td>
                    <td>{{ $transaction->notes ?: '—' }}</td>
                    <td>{{ $transaction->user?->name ?? __('Administrator') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12">{{ __('No transactions found') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
