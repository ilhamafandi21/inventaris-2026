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

document.querySelectorAll('[data-stock-item-form]').forEach((form) => {
    const selector = form.querySelector('[data-stock-item-mode]');
    const panels = form.querySelectorAll('[data-stock-mode-panel]');

    const updatePanels = () => {
        panels.forEach((panel) => {
            const isActive = panel.dataset.stockModePanel === selector.value;

            panel.hidden = !isActive;
            panel.disabled = !isActive;
        });
    };

    selector.addEventListener('change', updatePanels);
    updatePanels();
});

document.querySelectorAll('[data-bulk-delete-form]').forEach((form) => {
    const itemCheckboxes = Array.from(document.querySelectorAll('[data-bulk-delete-item]'))
        .filter((checkbox) => checkbox.form === form);
    const selectAllCheckbox = Array.from(document.querySelectorAll('[data-bulk-select-all]'))
        .find((checkbox) => checkbox.form === form);
    const submitButton = form.querySelector('[data-bulk-delete-button]');

    const updateSelection = () => {
        const selectedCount = itemCheckboxes.filter((checkbox) => checkbox.checked).length;

        submitButton.disabled = selectedCount === 0;
        selectAllCheckbox.checked = itemCheckboxes.length > 0 && selectedCount === itemCheckboxes.length;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < itemCheckboxes.length;
    };

    itemCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    selectAllCheckbox.addEventListener('change', () => {
        itemCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectAllCheckbox.checked;
        });

        updateSelection();
    });

    updateSelection();
});
