@extends('layouts.app')

@section('title', __('Internal movement'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('INTERNAL MOVEMENTS') }}</p>
            <h1>{{ __('Internal movement') }}</h1>
            <p class="page-subtitle">{{ __('Move an item to another office location without changing its stock.') }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Inventory') }}</a>
        </div>
    </section>

    @if ($items->isEmpty())
        <section class="panel empty-state">
            <div class="empty-icon">⇄</div>
            <h3>{{ __('No inventory items to move') }}</h3>
            <p>{{ __('Register an item through stock in before moving it internally.') }}</p>
            <a class="button button-primary" href="{{ route('stock.in.create') }}">{{ __('Stock in') }}</a>
        </section>
    @else
        <form class="panel form-panel" method="POST" action="{{ route('internal-movements.store') }}">
            @csrf
            <div class="form-grid">
                <div class="form-field form-field-wide">
                    <label for="inventory_item_id">{{ __('Item and current location') }} <span>*</span></label>
                    <select id="inventory_item_id" name="inventory_item_id" required>
                        <option value="">{{ __('Select an item') }}</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((int) old('inventory_item_id') === $item->id)>
                                {{ $item->code }} — {{ $item->name }} ({{ __('Current location: :location', ['location' => $item->location]) }})
                            </option>
                        @endforeach
                    </select>
                    @error('inventory_item_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="to_location">{{ __('Choose an existing location') }}</label>
                    <select id="to_location" name="to_location">
                        <option value="">{{ __('Select an existing location') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location }}" @selected(old('to_location') === $location)>{{ $location }}</option>
                        @endforeach
                    </select>
                    @error('to_location')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="new_location">{{ __('Or add a new location') }}</label>
                    <input id="new_location" name="new_location" type="text" maxlength="150" value="{{ old('new_location') }}" placeholder="{{ __('Example: Meeting room') }}">
                    <small>{{ __('Choose an existing location or enter a new one, but not both.') }}</small>
                    @error('new_location')<small class="field-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field form-field-wide">
                    <label for="notes">{{ __('Notes') }}</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="{{ __('Optional notes about this internal movement...') }}">{{ old('notes') }}</textarea>
                    @error('notes')<small class="field-error">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Cancel') }}</a>
                <button class="button button-primary" type="submit">{{ __('Record internal movement') }}</button>
            </div>
        </form>
    @endif

    @include('internal-movements._history')
@endsection
