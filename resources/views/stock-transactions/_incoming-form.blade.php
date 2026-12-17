<form class="panel form-panel" method="POST" action="{{ route('stock.in.store') }}" data-stock-item-form data-has-old-location="{{ old('location') !== null ? 'true' : 'false' }}" data-code-duplicate-message="{{ $errors->first('code') === __('This item code already exists. Please choose another code.') ? __('This item code already exists. Please choose another code.') : '' }}">
    @csrf

    <div class="form-grid">
        <div class="form-field form-field-wide">
            <label for="item_mode">{{ __('Incoming stock for') }} <span>*</span></label>
            <select id="item_mode" name="item_mode" data-stock-item-mode required>
                <option value="existing" @selected($itemMode === 'existing')>{{ __('An existing item') }}</option>
                <option value="new" @selected($itemMode === 'new')>{{ __('A new item') }}</option>
            </select>
            @error('item_mode')<small class="field-error">{{ $message }}</small>@enderror
        </div>

        <fieldset class="form-grid stock-mode-panel form-field-wide" data-stock-mode-panel="existing" @disabled($itemMode !== 'existing') @hidden($itemMode !== 'existing')>
            <div class="form-field form-field-wide">
                <label for="inventory_item_id">{{ __('Item') }} <span>*</span></label>
                <select id="inventory_item_id" name="inventory_item_id" required>
                    <option value="">{{ __('Select an item') }}</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-location="{{ $item->location }}" data-condition="{{ $item->condition }}" @selected((int) old('inventory_item_id') === $item->id)>
                            {{ $item->code }} — {{ $item->name }} ({{ __('Current stock: :quantity', ['quantity' => $item->quantity]) }})
                        </option>
                    @endforeach
                </select>
                @error('inventory_item_id')<small class="field-error">{{ $message }}</small>@enderror
            </div>
        </fieldset>

        <fieldset class="form-grid stock-mode-panel form-field-wide" data-stock-mode-panel="new" @disabled($itemMode !== 'new') @hidden($itemMode !== 'new')>
            <div class="form-field">
                <label for="code">{{ __('Item code') }} <span>*</span></label>
                <div class="code-input-group">
                    <input id="code" name="code" type="text" maxlength="30" value="{{ old('code', $suggestedCode) }}" data-item-code required>
                    <button class="code-refresh-button" type="button" data-code-refresh data-url="{{ route('stock.in.suggest-code') }}" data-error-message="{{ __('Could not generate an item code. Please try again.') }}" aria-label="{{ __('Generate an available item code') }}" title="{{ __('Generate an available item code') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 7v5h-5M4 17v-5h5m10-1a7 7 0 0 0-12.1-4.9L4 8m16 8-2.9 2.9A7 7 0 0 1 5 14"/></svg>
                    </button>
                </div>
                <small>{{ __('Codes are generated automatically, can be edited, and must be unique.') }}</small>
                @error('code')<small class="field-error" data-code-validation-error>{{ $message }}</small>@enderror
            </div>
            <div class="form-field">
                <label for="name">{{ __('Item name') }} <span>*</span></label>
                <input id="name" name="name" type="text" maxlength="150" value="{{ old('name') }}" placeholder="{{ __('Example: Office laptop') }}" required>
                @error('name')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="form-field">
                <label for="category">{{ __('Category') }} <span>*</span></label>
                <select id="category" name="category" required>
                    <option value="">{{ __('Select a category') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                @error('category')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="item_notes">{{ __('Item notes') }}</label>
                <textarea id="item_notes" name="item_notes" rows="3" maxlength="2000">{{ old('item_notes') }}</textarea>
                @error('item_notes')<small class="field-error">{{ $message }}</small>@enderror
            </div>
        </fieldset>

        <div class="form-field">
            <label for="location">{{ __('Location') }} <span>*</span></label>
            <input id="location" name="location" type="text" maxlength="150" value="{{ old('location') }}" placeholder="{{ __('Example: Administration office') }}" data-item-location required>
            @error('location')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="condition">{{ __('Condition') }} <span>*</span></label>
            <select id="condition" name="condition" data-item-condition required>
                <option value="">{{ __('Select a condition') }}</option>
                @foreach ($conditions as $value => $label)
                    <option value="{{ $value }}" @selected(old('condition', $itemMode === 'new' ? 'baik' : '') === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            @error('condition')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field">
            <label for="purchase_date">{{ __('Purchase date') }}</label>
            <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', now()->toDateString()) }}">
            @error('purchase_date')<small class="field-error">{{ $message }}</small>@enderror
        </div>

        <div class="form-field">
            <label for="quantity">{{ __('Quantity received') }} <span>*</span></label>
            <input id="quantity" name="quantity" type="number" min="1" max="999999" value="{{ old('quantity', 1) }}" required>
            @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
        </div>
        <div class="form-field form-field-wide">
            <label for="notes">{{ __('Notes') }}</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="{{ __('Optional notes about this stock movement...') }}">{{ old('notes') }}</textarea>
            @error('notes')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="{{ route('inventory.index') }}">{{ __('Cancel') }}</a>
        <button class="button button-primary" type="submit">{{ __('Record stock in') }}</button>
    </div>
</form>
