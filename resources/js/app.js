import './bootstrap';

document.querySelectorAll('[data-open-developer-dialog]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const dialog = document.querySelector('#developer-dialog');

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

async function loadSensitiveData(button, dataAttribute) {
    const status = document.querySelector('[data-two-factor-status]');
    const target = document.getElementById(button.dataset.target ?? '');

    if (!(target instanceof HTMLElement) || !(status instanceof HTMLElement)) {
        return;
    }

    button.disabled = true;
    status.textContent = 'Loading securely…';

    try {
        const response = await fetch(button.dataset.url ?? '', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        const payload = await response.json();

        if (dataAttribute === 'secretKey') {
            if (typeof payload.secretKey !== 'string' || payload.secretKey.length === 0) {
                throw new Error('The setup key was not present in the response');
            }

            target.textContent = payload.secretKey;
        } else {
            if (!Array.isArray(payload) || !payload.every((code) => typeof code === 'string')) {
                throw new Error('The recovery codes response was invalid');
            }

            target.replaceChildren(...payload.map((code) => {
                const item = document.createElement('li');
                item.textContent = code;
                return item;
            }));
        }

        status.textContent = 'Loaded. Keep this information private.';
    } catch (error) {
        console.error('Unable to load two-factor security data.', error);
        status.textContent = 'Could not load this information. Refresh the page and try again.';
    } finally {
        button.disabled = false;
    }
}

document.querySelectorAll('[data-load-secret]').forEach((button) => {
    button.addEventListener('click', () => loadSensitiveData(button, 'secretKey'));
});

document.querySelectorAll('[data-load-recovery-codes]').forEach((button) => {
    button.addEventListener('click', () => loadSensitiveData(button, 'recoveryCodes'));
});

const loginForm = document.querySelector('[data-auth-login-form]');

if (loginForm instanceof HTMLFormElement) {
    const submitButton = loginForm.querySelector('[data-auth-login-submit]');
    const captchaStatus = loginForm.querySelector('[data-turnstile-status]');
    const turnstileRequired = loginForm.dataset.turnstileRequired === 'true';
    const turnstileConfigured = loginForm.dataset.turnstileConfigured === 'true';
    let isSubmitting = false;

    const setCaptchaState = (verified, message) => {
        loginForm.dataset.turnstileVerified = verified ? 'true' : 'false';

        if (submitButton instanceof HTMLButtonElement && turnstileRequired) {
            submitButton.disabled = !verified;
        }

        if (captchaStatus instanceof HTMLElement && message) {
            captchaStatus.textContent = message;
        }
    };

    if (turnstileRequired) {
        setCaptchaState(
            false,
            turnstileConfigured
                ? 'Complete Cloudflare verification to enable sign in.'
                : 'Sign-in verification is unavailable. Contact your administrator.',
        );

        window.payTrustTurnstileVerified = (token) => {
            setCaptchaState(
                typeof token === 'string' && token.length > 0,
                'Verification complete. Sign in is ready.',
            );
        };
        window.payTrustTurnstileExpired = () => {
            setCaptchaState(false, 'Verification expired. Complete it again to sign in.');
        };
        window.payTrustTurnstileError = () => {
            setCaptchaState(false, 'Verification could not be completed. Try again.');
        };
    }

    loginForm.addEventListener('submit', (event) => {
        if (turnstileRequired) {
            const tokenInput = loginForm.querySelector('input[name="cf-turnstile-response"]');
            const tokenReady = tokenInput instanceof HTMLInputElement && tokenInput.value.trim() !== '';

            if (!turnstileConfigured || !tokenReady || loginForm.dataset.turnstileVerified !== 'true') {
                event.preventDefault();
                setCaptchaState(false, 'Complete Cloudflare verification to enable sign in.');
                return;
            }
        }

        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        isSubmitting = true;

        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');

            const spinner = document.createElement('span');
            spinner.className = 'auth-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            submitButton.replaceChildren(spinner, document.createTextNode('Signing in…'));
        }
    });
}
