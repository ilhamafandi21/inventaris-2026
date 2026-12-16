<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Inventory report') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #17251f; font-size: 10px; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        p { margin: 0 0 6px; color: #56635c; }
        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        th, td { padding: 7px 6px; border: 1px solid #dfe5e1; text-align: left; }
        th { background: #e8f6ed; font-size: 9px; text-transform: uppercase; }
        td { font-size: 9px; }
    </style>
</head>
<body>
    <h1>{{ __('Inventory report') }}</h1>
    <p>{{ __('Generated at') }}: {{ $generatedAt->format('Y-m-d H:i:s') }}</p>
    <p>{{ __('Filters') }}: {{ $filterSummary }}</p>

    <table>
        <thead>
            <tr>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Item name') }}</th>
                <th>{{ __('Category') }}</th>
                <th>{{ __('Location') }}</th>
                <th>{{ __('Quantity') }}</th>
                <th>{{ __('Condition') }}</th>
                <th>{{ __('Purchase date') }}</th>
                <th>{{ __('Notes') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->code }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category }}</td>
                    <td>{{ $item->location }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ __($conditions[$item->condition]) }}</td>
                    <td>{{ $item->purchase_date?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $item->notes ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">{{ __('No items found') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
