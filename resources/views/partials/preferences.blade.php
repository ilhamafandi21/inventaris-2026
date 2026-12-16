<div class="preferences">
    <form class="language-form" method="POST" action="{{ route('language.update') }}">
        @csrf
        <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
        <label class="sr-only" for="locale-switcher">{{ __('Language') }}</label>
        <select id="locale-switcher" name="locale" aria-label="{{ __('Language') }}" onchange="this.form.submit()">
            <option value="id" @selected(app()->getLocale() === 'id')>Bahasa Indonesia</option>
            <option value="en" @selected(app()->getLocale() === 'en')>English</option>
        </select>
        <noscript><button class="preference-submit" type="submit">{{ __('Apply') }}</button></noscript>
    </form>
    <button
        class="theme-toggle"
        type="button"
        data-theme-toggle
        data-label-dark="{{ __('Dark mode') }}"
        data-label-light="{{ __('Light mode') }}"
        aria-label="{{ __('Dark mode') }}"
        aria-pressed="false"
        title="{{ __('Dark mode') }}"
    >
        <span data-theme-icon aria-hidden="true">◐</span>
        <span data-theme-label>{{ __('Dark mode') }}</span>
    </button>
</div>
