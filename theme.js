(() => {
    'use strict';

    const root = document.documentElement;
    const storageKey = 'hospital-color-mode';
    let mode = 'light';

    try {
        if (localStorage.getItem(storageKey) === 'dark') mode = 'dark';
    } catch {
        // A browser can block storage. The toggle still works on this page.
    }

    root.dataset.bsTheme = mode;

    document.addEventListener('DOMContentLoaded', () => {
        const buttons = document.querySelectorAll('[data-theme-toggle]');

        function updateButtons() {
            const dark = root.dataset.bsTheme === 'dark';
            buttons.forEach(button => {
                button.setAttribute('aria-pressed', String(dark));
                button.querySelector('[data-theme-label]').textContent =
                    dark ? 'Light mode' : 'Dark mode';
            });
        }

        buttons.forEach(button => {
            button.hidden = false;
            button.addEventListener('click', () => {
                const nextMode = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
                root.dataset.bsTheme = nextMode;
                try {
                    localStorage.setItem(storageKey, nextMode);
                } catch {
                    // Keep the active mode even if saving is unavailable.
                }
                updateButtons();
            });
        });

        updateButtons();
    });
})();
