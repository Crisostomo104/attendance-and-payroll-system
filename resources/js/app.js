import './bootstrap';
import './password-visibility';

function shakeElement(element) {
    element.classList.remove('form-shake');
    void element.offsetWidth;
    element.classList.add('form-shake');
}

document.querySelectorAll('[role="alert"]:not([hidden])').forEach((alert) => {
    const form = alert instanceof HTMLElement
        ? alert.closest('form') ?? alert.parentElement?.querySelector('form')
        : null;

    form?.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
        if (field instanceof HTMLElement) {
            shakeElement(field);
        }
    });
});

document.addEventListener('invalid', (event) => {
    const field = event.target;

    if (field instanceof HTMLElement && field instanceof HTMLInputElement) {
        field.setAttribute('aria-invalid', 'true');
        shakeElement(field);
    }
}, true);

document.addEventListener('input', (event) => {
    const field = event.target;

    if (field instanceof HTMLElement && field.getAttribute('aria-invalid') === 'true') {
        field.removeAttribute('aria-invalid');
        field.classList.remove('form-shake');
    }
}, true);

const phoneInput = document.querySelector('[data-phone-mask]');

if (phoneInput instanceof HTMLInputElement) {
    const formatPhoneNumber = (value) => {
        const digits = value.replace(/[^0-9]/g, '').slice(0, 11);

        if (digits.length > 7) {
            return `${digits.slice(0, 4)}-${digits.slice(4, 7)}-${digits.slice(7)}`;
        }

        if (digits.length > 4) {
            return `${digits.slice(0, 4)}-${digits.slice(4)}`;
        }

        return digits;
    };

    const formatPhoneInput = () => {
        const selectionStart = phoneInput.selectionStart ?? phoneInput.value.length;
        const digitsBeforeCaret = phoneInput.value.slice(0, selectionStart).replace(/[^0-9]/g, '').length;
        const formatted = formatPhoneNumber(phoneInput.value);
        phoneInput.value = formatted;

        let caretPosition = 0;
        let digitCount = 0;

        while (caretPosition < formatted.length && digitCount < digitsBeforeCaret) {
            if (/[0-9]/.test(formatted[caretPosition])) {
                digitCount++;
            }

            caretPosition++;
        }

        if ((digitsBeforeCaret === 4 || digitsBeforeCaret === 7) && formatted[caretPosition] === '-') {
            caretPosition++;
        }

        phoneInput.setSelectionRange(caretPosition, caretPosition);
    };

    phoneInput.value = formatPhoneNumber(phoneInput.value);
    phoneInput.addEventListener('beforeinput', (event) => {
        const selectionStart = phoneInput.selectionStart ?? phoneInput.value.length;
        const selectionEnd = phoneInput.selectionEnd ?? selectionStart;

        if (
            event.inputType === 'deleteContentBackward'
            && selectionStart === selectionEnd
            && phoneInput.value[selectionStart - 1] === '-'
        ) {
            event.preventDefault();
            phoneInput.setRangeText('', selectionStart - 2, selectionStart - 1, 'start');
            formatPhoneInput();
            return;
        }

        if (
            event.inputType === 'deleteContentForward'
            && selectionStart === selectionEnd
            && phoneInput.value[selectionStart] === '-'
        ) {
            event.preventDefault();
            phoneInput.setRangeText('', selectionStart + 1, selectionStart + 2, 'start');
            formatPhoneInput();
            return;
        }

        if (event.inputType.startsWith('insert') && event.data !== null && /[^0-9]/.test(event.data)) {
            event.preventDefault();
        }
    });
    phoneInput.addEventListener('paste', (event) => {
        event.preventDefault();

        const pastedDigits = event.clipboardData?.getData('text').replace(/[^0-9]/g, '') ?? '';
        const start = phoneInput.selectionStart ?? phoneInput.value.length;
        const end = phoneInput.selectionEnd ?? start;

        phoneInput.setRangeText(pastedDigits, start, end, 'end');
        formatPhoneInput();
    });
    phoneInput.addEventListener('input', formatPhoneInput);
}

const passwordChangeForm = document.querySelector('[data-password-change-form]');

if (passwordChangeForm instanceof HTMLFormElement) {
    const newPassword = passwordChangeForm.querySelector('#password');
    const confirmation = passwordChangeForm.querySelector('#password_confirmation');
    const strengthBox = passwordChangeForm.querySelector('[data-password-strength]');
    const strengthTrack = passwordChangeForm.querySelector('[role="progressbar"]');
    const strengthFill = passwordChangeForm.querySelector('[data-password-strength-fill]');
    const strengthLabel = passwordChangeForm.querySelector('[data-password-strength-label]');
    const strengthScore = passwordChangeForm.querySelector('[data-password-strength-score]');

    if (
        newPassword instanceof HTMLInputElement
        && confirmation instanceof HTMLInputElement
    ) {
        const updateStrength = (value) => {
            if (!(strengthBox instanceof HTMLElement) || !(strengthFill instanceof HTMLElement)) {
                return;
            }

            const checks = [
                Array.from(value).length >= 14,
                /\p{Lu}/u.test(value),
                /\p{Ll}/u.test(value),
                /\p{N}/u.test(value),
                /[\p{Z}\p{S}\p{P}]/u.test(value),
            ];
            const passed = value ? checks.filter(Boolean).length : 0;

            let level = 'empty';
            let label = 'Enter a new password';

            if (value) {
                if (passed <= 2) {
                    level = 'weak';
                    label = 'Weak';
                } else if (passed === 3) {
                    level = 'fair';
                    label = 'Fair';
                } else if (passed === 4) {
                    level = 'good';
                    label = 'Almost there';
                } else {
                    level = 'strong';
                    label = 'Strong password';
                }
            }

            strengthBox.dataset.level = level;
            strengthFill.style.width = `${(passed / 5) * 100}%`;
            if (strengthTrack instanceof HTMLElement) {
                strengthTrack.setAttribute('aria-valuenow', String(passed));
            }
            if (strengthLabel instanceof HTMLElement) {
                strengthLabel.textContent = label;
            }
            if (strengthScore instanceof HTMLElement) {
                strengthScore.textContent = `${passed}/5`;
            }
        };

        const validateNewPassword = () => {
            const value = newPassword.value;
            const characterCount = Array.from(value).length;
            let message = '';

            if (value && characterCount < 14) {
                message = 'Use at least 14 characters.';
            } else if (value && !/\p{Lu}/u.test(value)) {
                message = 'Include at least one uppercase letter.';
            } else if (value && !/\p{Ll}/u.test(value)) {
                message = 'Include at least one lowercase letter.';
            } else if (value && !/\p{N}/u.test(value)) {
                message = 'Include at least one number.';
            } else if (value && !/[\p{Z}\p{S}\p{P}]/u.test(value)) {
                message = 'Include at least one symbol.';
            }

            newPassword.setCustomValidity(message);
            newPassword.setAttribute('aria-invalid', message ? 'true' : 'false');
            updateStrength(value);
        };

        const validateConfirmation = () => {
            const message = confirmation.value && confirmation.value !== newPassword.value
                ? 'The new passwords do not match.'
                : '';

            confirmation.setCustomValidity(message);
            confirmation.setAttribute('aria-invalid', message ? 'true' : 'false');
        };

        updateStrength(newPassword.value);
        newPassword.addEventListener('input', () => {
            validateNewPassword();
            validateConfirmation();
        });
        confirmation.addEventListener('input', validateConfirmation);
    }
}

document.querySelectorAll('[data-open-developer-dialog]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const dialog = document.querySelector('#developer-dialog');

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

const loginForm = document.querySelector('[data-auth-login-form]');

if (loginForm instanceof HTMLFormElement) {
    const submitButton = loginForm.querySelector('[data-auth-login-submit]');
    const passwordInput = loginForm.querySelector('#password');
    const errorMessage = document.querySelector('[data-auth-login-error]');
    const captchaStatus = loginForm.querySelector('[data-turnstile-status]');
    const turnstileRequired = loginForm.dataset.turnstileRequired === 'true';
    const turnstileConfigured = loginForm.dataset.turnstileConfigured === 'true';
    let isSubmitting = false;
    let retryAfterSeconds = 0;
    let countdownInterval = null;

    const updateSubmitButton = () => {
        if (!(submitButton instanceof HTMLButtonElement) || isSubmitting) {
            return;
        }

        if (retryAfterSeconds > 0) {
            const minutes = Math.floor(retryAfterSeconds / 60);
            const seconds = String(retryAfterSeconds % 60).padStart(2, '0');
            submitButton.disabled = true;
            submitButton.textContent = `Try again in ${minutes}:${seconds}`;
            return;
        }

        submitButton.disabled = turnstileRequired && loginForm.dataset.turnstileVerified !== 'true';
        submitButton.textContent = 'Sign in';
    };

    const startLoginCooldown = (seconds) => {
        const duration = Math.ceil(Number(seconds));

        if (!Number.isFinite(duration) || duration <= 0) {
            return;
        }

        if (countdownInterval !== null) {
            window.clearInterval(countdownInterval);
        }

        const retryAt = Date.now() + duration * 1000;
        const updateCountdown = () => {
            retryAfterSeconds = Math.max(0, Math.ceil((retryAt - Date.now()) / 1000));
            updateSubmitButton();

            if (retryAfterSeconds === 0 && countdownInterval !== null) {
                window.clearInterval(countdownInterval);
                countdownInterval = null;
            }
        };

        updateCountdown();
        countdownInterval = window.setInterval(updateCountdown, 250);
    };

    const setCaptchaState = (verified, message) => {
        loginForm.dataset.turnstileVerified = verified ? 'true' : 'false';
        updateSubmitButton();

        if (captchaStatus instanceof HTMLElement && message) {
            captchaStatus.textContent = message;
        }
    };

    const showLoginError = (message) => {
        if (errorMessage instanceof HTMLElement) {
            errorMessage.textContent = message;
            errorMessage.hidden = false;
        }
    };

    const markPasswordFieldInvalid = () => {
        if (passwordInput instanceof HTMLInputElement) {
            passwordInput.setAttribute('aria-invalid', 'true');
            shakeElement(passwordInput);
        }
    };

    const resetSubmitButton = () => {
        if (!(submitButton instanceof HTMLButtonElement)) {
            return;
        }

        submitButton.removeAttribute('aria-busy');
        updateSubmitButton();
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

    startLoginCooldown(loginForm.dataset.loginRetryAfter);

    loginForm.addEventListener('input', () => {
        if (errorMessage instanceof HTMLElement) {
            errorMessage.hidden = true;
            errorMessage.textContent = '';
        }
    });

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (isSubmitting || retryAfterSeconds > 0) {
            return;
        }

        if (turnstileRequired) {
            const tokenInput = loginForm.querySelector('input[name="cf-turnstile-response"]');
            const tokenReady = tokenInput instanceof HTMLInputElement && tokenInput.value.trim() !== '';

            if (!turnstileConfigured || !tokenReady || loginForm.dataset.turnstileVerified !== 'true') {
                setCaptchaState(false, 'Complete Cloudflare verification to enable sign in.');
                showLoginError('Complete the Cloudflare verification before signing in.');
                return;
            }
        }

        isSubmitting = true;

        if (errorMessage instanceof HTMLElement) {
            errorMessage.hidden = true;
            errorMessage.textContent = '';
        }

        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');

            const spinner = document.createElement('span');
            spinner.className = 'auth-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            submitButton.replaceChildren(spinner, document.createTextNode('Signing in…'));
        }

        try {
            const response = await fetch(loginForm.action, {
                method: loginForm.method,
                body: new FormData(loginForm),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => null);

            if (!response.ok) {
                const validationMessages = Object.values(payload?.errors ?? {}).flat();
                const firstValidationMessage = validationMessages.find((message) => typeof message === 'string');
                const message = response.status === 429
                    ? payload?.message ?? 'Too many sign-in attempts. Please wait a moment and try again.'
                    : response.status >= 500
                        ? 'Sign-in is temporarily unavailable. Please try again shortly.'
                        : firstValidationMessage ?? payload?.message ?? 'We could not sign you in. Check your details and try again.';

                showLoginError(message);

                if (response.status === 422 && response.headers.get('X-Login-Failure') === 'credentials') {
                    markPasswordFieldInvalid();
                }

                if (response.status === 429) {
                    startLoginCooldown(response.headers.get('Retry-After') ?? payload?.retry_after);
                }

                if (turnstileRequired) {
                    setCaptchaState(false, 'Verification expired. Complete it again to sign in.');

                    if (typeof window.turnstile?.reset === 'function') {
                        window.turnstile.reset();
                    }
                }

                return;
            }

            const destination = loginForm.dataset.successUrl ?? loginForm.dataset.dashboardUrl;

            if (!destination) {
                throw new Error('The sign-in response did not include a valid destination.');
            }

            let safeDestination = new URL(destination, window.location.origin);

            if (safeDestination.origin !== window.location.origin) {
                safeDestination = new URL(loginForm.dataset.dashboardUrl ?? '/dashboard', window.location.origin);
            }

            window.location.assign(safeDestination.href);
        } catch (error) {
            console.error('Unable to complete sign-in.', error);
            showLoginError('We could not complete sign-in. Please check your connection and try again.');
        } finally {
            isSubmitting = false;
            resetSubmitButton();
        }
    });
}
