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
    const codeInput = form.querySelector('[data-item-code]');
    const codeRefreshButton = form.querySelector('[data-code-refresh]');
    const itemSelector = form.querySelector('[name="inventory_item_id"]');
    const itemLocationInput = form.querySelector('[data-item-location]');
    const itemConditionSelect = form.querySelector('[data-item-condition]');
    const duplicateCodeMessage = form.dataset.codeDuplicateMessage;

    if (duplicateCodeMessage) {
        window.alert(duplicateCodeMessage);
    }

    const clearDuplicateCodeError = () => {
        if (!form.dataset.codeDuplicateMessage) {
            return;
        }

        const codeError = form.querySelector('[data-code-validation-error]');
        if (codeError) {
            codeError.remove();
        }

        const errorSummary = document.querySelector('.alert-error');
        const duplicateError = Array.from(errorSummary?.querySelectorAll('li') || [])
            .find((error) => error.textContent.trim() === duplicateCodeMessage);

        if (duplicateError) {
            duplicateError.remove();
        }

        if (errorSummary && !errorSummary.querySelector('li')) {
            errorSummary.remove();
        }

        form.dataset.codeDuplicateMessage = '';
    };

    const updatePanels = () => {
        panels.forEach((panel) => {
            const isActive = panel.dataset.stockModePanel === selector.value;

            panel.hidden = !isActive;
            panel.disabled = !isActive;
        });
    };

    const updateExistingItemDetails = () => {
        const selectedOption = itemSelector.selectedOptions[0];

        if (selectedOption && selectedOption.value) {
            itemLocationInput.value = selectedOption.dataset.location;
            itemConditionSelect.value = selectedOption.dataset.condition;
        }
    };

    selector.addEventListener('change', () => {
        updatePanels();

        if (selector.value === 'existing') {
            updateExistingItemDetails();
        } else {
            itemLocationInput.value = '';
            itemConditionSelect.value = 'baik';
        }
    });
    itemSelector.addEventListener('change', updateExistingItemDetails);
    codeInput.addEventListener('input', clearDuplicateCodeError);
    updatePanels();

    if (selector.value === 'existing' && itemSelector.value && form.dataset.hasOldLocation !== 'true') {
        updateExistingItemDetails();
    }

    codeRefreshButton.addEventListener('click', async () => {
        codeRefreshButton.disabled = true;
        codeRefreshButton.setAttribute('aria-busy', 'true');

        try {
            const suggestionUrl = new URL(codeRefreshButton.dataset.url, window.location.origin);
            suggestionUrl.searchParams.set('current', codeInput.value);

            const response = await fetch(suggestionUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Code suggestion request failed with status ${response.status}.`);
            }

            const result = await response.json();

            if (typeof result.code !== 'string' || result.code.length === 0) {
                throw new Error('Code suggestion response did not contain a valid code.');
            }

            codeInput.value = result.code;
            codeInput.dispatchEvent(new Event('input', { bubbles: true }));
            codeInput.focus();
        } catch (error) {
            console.error(error);
            window.alert(codeRefreshButton.dataset.errorMessage);
        } finally {
            codeRefreshButton.disabled = false;
            codeRefreshButton.removeAttribute('aria-busy');
        }
    });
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
