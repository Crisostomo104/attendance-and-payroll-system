const notice = document.querySelector('[data-cookie-notice]');
const dismiss = document.querySelector('[data-cookie-notice-dismiss]');

if (notice instanceof HTMLElement && dismiss instanceof HTMLButtonElement) {
    const storageKey = 'paytrust.cookie-notice.dismissed.v1';

    const isDismissed = () => {
        try {
            return localStorage.getItem(storageKey) === '1';
        } catch {
            return false;
        }
    };

    const markDismissed = () => {
        try {
            localStorage.setItem(storageKey, '1');
        } catch {
            // Ignore storage errors in restricted browsing modes.
        }
    };

    if (isDismissed()) {
        notice.hidden = true;
    } else {
        notice.hidden = false;
    }

    dismiss.addEventListener('click', () => {
        markDismissed();
        notice.hidden = true;
    });
}
