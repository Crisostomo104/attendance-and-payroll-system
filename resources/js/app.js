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
