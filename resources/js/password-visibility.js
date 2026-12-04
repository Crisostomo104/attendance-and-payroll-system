document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls') ?? '');

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        const isVisible = input.type === 'password';
        input.type = isVisible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(isVisible));
        const label = isVisible
            ? button.dataset.hideLabel ?? 'Hide password'
            : button.dataset.showLabel ?? 'Show password';
        button.setAttribute('aria-label', label);

        const showIcon = button.querySelector('[data-password-icon="show"]');
        const hideIcon = button.querySelector('[data-password-icon="hide"]');

        if (showIcon instanceof SVGElement && hideIcon instanceof SVGElement) {
            showIcon.toggleAttribute('hidden', isVisible);
            hideIcon.toggleAttribute('hidden', !isVisible);
        }

        input.focus({ preventScroll: true });
    });
});
