const themeButtons = document.querySelectorAll('[data-theme-toggle]');

themeButtons.forEach((button) => {
    const label = button.querySelector('[data-theme-label]');
    const icon = button.querySelector('[data-theme-icon]');

    const updateButton = () => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        const nextLabel = isDark ? button.dataset.labelLight : button.dataset.labelDark;

        label.textContent = nextLabel;
        button.setAttribute('aria-label', nextLabel);
        button.setAttribute('aria-pressed', String(isDark));
        button.title = nextLabel;
        icon.textContent = isDark ? '☀' : '☾';
    };

    updateButton();

    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

        document.documentElement.dataset.theme = nextTheme;
        localStorage.setItem('inventaris-theme', nextTheme);
        updateButton();
    });
});
