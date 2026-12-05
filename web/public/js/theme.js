(function () {
    const storageKey = 'hegiastock-theme';
    let theme = 'light';

    try {
        theme = localStorage.getItem(storageKey) === 'dark'
            ? 'dark'
            : 'light';
    } catch (error) {
        console.warn('No se pudo leer la preferencia del tema.', error);
    }

    document.documentElement.dataset.theme = theme;

    document.addEventListener('DOMContentLoaded', function () {
        const buttons = document.querySelectorAll('[data-theme-toggle]');

        function updateButtons() {
            const isDark = theme === 'dark';

            buttons.forEach(function (button) {
                button.textContent = isDark
                    ? '☀ Modo claro'
                    : '☾ Modo oscuro';
                button.setAttribute(
                    'aria-label',
                    isDark
                        ? 'Cambiar a modo claro'
                        : 'Cambiar a modo oscuro'
                );
                button.setAttribute('aria-pressed', String(isDark));
            });
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                theme = theme === 'dark' ? 'light' : 'dark';
                document.documentElement.dataset.theme = theme;

                try {
                    localStorage.setItem(storageKey, theme);
                } catch (error) {
                    console.warn(
                        'No se pudo guardar la preferencia del tema.',
                        error
                    );
                }

                updateButtons();
            });
        });

        updateButtons();
    });
})();
