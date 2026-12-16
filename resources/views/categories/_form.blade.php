<form class="panel form-panel" method="POST" action="{{ $category ? route('categories.update', $category) : route('categories.store') }}">
    @csrf
    @if ($category)
        @method('PUT')
    @endif

    <div class="form-grid">
        <div class="form-field form-field-wide">
            <label for="name">{{ __('Category name') }} <span>*</span></label>
            <input id="name" name="name" type="text" maxlength="100" value="{{ old('name', $category?->name) }}" placeholder="{{ __('Example: Electronics') }}" required autofocus>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-secondary" href="{{ route('categories.index') }}">{{ __('Cancel') }}</a>
        <button class="button button-primary" type="submit">{{ $category ? __('Save changes') : __('Save category') }}</button>
    </div>
</form>
