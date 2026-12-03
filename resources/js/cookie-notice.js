const notice = document.querySelector('[data-cookie-notice]');
const dismiss = document.querySelector('[data-cookie-notice-dismiss]');

if (notice instanceof HTMLElement && dismiss instanceof HTMLButtonElement) {
    const storageKey = 'paytrust.cookie-notice.dismissed.v1';

    if (sessionStorage.getItem(storageKey) === '1') {
        notice.hidden = true;
    } else {
        notice.hidden = false;
    }

    dismiss.addEventListener('click', () => {
        sessionStorage.setItem(storageKey, '1');
        notice.hidden = true;
    });
}
