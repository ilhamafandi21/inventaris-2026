@extends('layouts.app')

@section('title', __('Stock out'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow"><a href="{{ route('inventory.index') }}">{{ __('INVENTORY') }}</a> / {{ __('STOCK OUT') }}</p>
            <h1>{{ __('Stock out') }}</h1>
            <p class="page-subtitle">{{ __('Record items leaving inventory. The quantity cannot exceed available stock.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('stock.in.create') }}">{{ __('Stock in') }}</a>
        </div>
    </section>

    @if ($items->isEmpty())
        <section class="panel empty-state">
            <div class="empty-icon">↗</div>
            <h3>{{ __('No stock is available to issue') }}</h3>
            <p>{{ __('Record incoming stock before creating a stock-out transaction.') }}</p>
            <a class="button button-primary" href="{{ route('stock.in.create') }}">{{ __('Stock in') }}</a>
        </section>
    @else
        <form class="panel form-panel" method="POST" action="{{ route('stock.out.store') }}">
            @csrf
            <div class="form-grid">
                <div class="form-field form-field-wide">
                    <label for="inventory_item_id">{{ __('Item') }} <span>*</span></label>
                    <select id="inventory_item_id" name="inventory_item_id" required>
                        <option value="">{{ __('Select an item') }}</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((int) old('inventory_item_id') === $item->id)>
                                {{ $item->code }} — {{ $item->name }} ({{ __('Available: :quantity', ['quantity' => $item->quantity]) }})
                            </option>
                        @endforeach
                    </select>
                    @error('inventory_item_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="invoice_number">{{ __('Invoice number') }} <span>*</span></label>
                    <input id="invoice_number" name="invoice_number" type="text" maxlength="50" value="{{ old('invoice_number', $suggestedInvoiceNumber) }}" required>
                    <small>{{ __('An invoice number is generated automatically and can be edited.') }}</small>
                    @error('invoice_number')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="transaction_date">{{ __('Transaction date') }} <span>*</span></label>
                    <input id="transaction_date" name="transaction_date" type="datetime-local" value="{{ old('transaction_date', now()->format('Y-m-d\TH:i')) }}" required>
                    @error('transaction_date')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="quantity">{{ __('Quantity issued') }} <span>*</span></label>
                    <input id="quantity" name="quantity" type="number" min="1" max="999999" value="{{ old('quantity', 1) }}" required>
                    @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field form-field-wide">
                    <label for="destination">{{ __('Destination') }} <span>*</span></label>
                    <input id="destination" name="destination" type="text" maxlength="150" value="{{ old('destination') }}" required>
                    @error('destination')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field form-field-wide">
                    <label for="notes">{{ __('Notes') }}</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="{{ __('Optional notes about this stock movement...') }}">{{ old('notes') }}</textarea>
                    @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Cancel') }}</a>
                <button class="button button-primary" type="submit">{{ __('Record stock out') }}</button>
            </div>
        </form>
    @endif

    @include('stock-transactions._history', [
        'historyTitle' => __('Outgoing stock history'),
        'showOutgoingDetails' => true,
        'direction' => 'out',
    ])
@endsection
