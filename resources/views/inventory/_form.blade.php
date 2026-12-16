<form class="panel form-panel" method="POST" action="{{ $item ? route('inventory.update', $item) : route('inventory.store') }}">
    @csrf
    @if ($item)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="form-field">
            <label for="code">{{ __('Item code') }} <span>*</span></label>
            <input id="code" name="code" type="text" maxlength="30" value="{{ old('code', $item?->code ?? $suggestedCode) }}" placeholder="{{ __('Example: INV-006') }}" required>
            <small>{{ __('Codes are generated automatically, can be edited, and must be unique.') }}</small>
            @error('code')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="name">{{ __('Item name') }} <span>*</span></label>
            <input id="name" name="name" type="text" maxlength="150" value="{{ old('name', $item?->name) }}" placeholder="{{ __('Example: Office laptop') }}" required>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="category">{{ __('Category') }} <span>*</span></label>
            <select id="category" name="category" required>
                <option value="">{{ __('Select a category') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category', $item?->category) === $category)>{{ $category }}</option>
                @endforeach
            </select>
            @if ($categories === [])
                <small class="field-error">{{ __('Add a category before creating an inventory item.') }} <a href="{{ route('categories.create') }}">{{ __('Add category') }}</a></small>
            @endif
            @error('category')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="location">{{ __('Location') }} <span>*</span></label>
            <input id="location" name="location" type="text" maxlength="150" value="{{ old('location', $item?->location) }}" placeholder="{{ __('Example: Administration office') }}" required>
            @error('location')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="quantity">{{ __('Quantity') }} <span>*</span></label>
            <input id="quantity" name="quantity" type="number" min="0" max="999999" value="{{ old('quantity', $item?->quantity ?? 1) }}" required>
            @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="condition">{{ __('Condition') }} <span>*</span></label>
            <select id="condition" name="condition" required>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(old('condition', $item?->condition ?? 'baik') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            @error('condition')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="purchase_date">{{ __('Purchase date') }}</label>
            <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', $item?->purchase_date?->format('Y-m-d')) }}">
            @error('purchase_date')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field form-field-wide">
            <label for="notes">{{ __('Notes') }}</label>
            <textarea id="notes" name="notes" rows="4" maxlength="2000" placeholder="{{ __('Additional details, such as serial number or warranty information...') }}">{{ old('notes', $item?->notes) }}</textarea>
            @error('notes')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Cancel') }}</a>
        <button class="button button-primary" type="submit">{{ $item ? __('Save changes') : __('Save item') }}</button>
    </div>
</form>
