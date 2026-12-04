import QRCode from 'qrcode';

function initQrPreview() {
    const target = document.querySelector('[data-qr-token]');
    if (!target) {
        return;
    }

    const token = target.getAttribute('data-qr-token');
    if (!token) {
        return;
    }

    QRCode.toCanvas(target, token, {
        width: 220,
        margin: 2,
        color: {
            dark: '#0F2E3D',
            light: '#FFFFFF',
        },
    });
}

function initKioskScanner() {
    const root = document.querySelector('[data-kiosk-root]');
    if (!root) {
        return;
    }

    const clockEl = root.querySelector('[data-kiosk-clock]');
    const dateEl = root.querySelector('[data-kiosk-date]');
    const form = root.querySelector('[data-kiosk-form]');
    const input = root.querySelector('[data-kiosk-input]');
    const card = root.querySelector('[data-kiosk-result-card]');
    const badgeEl = root.querySelector('[data-kiosk-result-badge]');
    const nameEl = root.querySelector('[data-kiosk-result-name]');
    const msgEl = root.querySelector('[data-kiosk-result-message]');
    const feedEl = root.querySelector('[data-kiosk-feed]');
    const scanUrl = root.getAttribute('data-scan-url');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let resetTimer = null;

    const updateClock = () => {
        const now = new Date();
        if (clockEl) {
            clockEl.textContent = now.toLocaleTimeString('en-PH', {
                timeZone: 'Asia/Manila',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
            });
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('en-PH', {
                timeZone: 'Asia/Manila',
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric',
            });
        }
    };

    updateClock();
    setInterval(updateClock, 1000);

    const keepFocus = () => {
        if (input && document.activeElement !== input) {
            input.focus();
        }
    };

    keepFocus();
    document.addEventListener('click', keepFocus);

    const showResult = (data) => {
        if (!card) {
            return;
        }
        card.classList.remove('kiosk-state-in', 'kiosk-state-out', 'kiosk-state-duplicate', 'kiosk-state-denied');
        const stateClass = `kiosk-state-${String(data.result || 'denied').toLowerCase()}`;
        card.classList.add(stateClass);

        if (badgeEl) {
            badgeEl.textContent = data.result || 'ERROR';
        }
        if (nameEl) {
            nameEl.textContent = data.employee_name || 'Unknown ID';
        }
        if (msgEl) {
            msgEl.textContent = data.message || '';
        }

        if ((data.result === 'IN' || data.result === 'OUT') && feedEl) {
            const emptyNote = feedEl.querySelector('[data-kiosk-feed-empty]');
            if (emptyNote) {
                emptyNote.remove();
            }
            const item = document.createElement('div');
            item.className = 'kiosk-feed-row';
            item.innerHTML = `
                <div>
                    <strong></strong>
                    <small></small>
                </div>
                <span class="kiosk-feed-pill"></span>
            `;
            item.querySelector('strong').textContent = data.employee_name || '';
            item.querySelector('small').textContent = data.time_local || '';
            const pill = item.querySelector('.kiosk-feed-pill');
            pill.textContent = data.result;
            pill.classList.add(`kiosk-pill-${data.result.toLowerCase()}`);
            feedEl.prepend(item);
            while (feedEl.children.length > 8) {
                feedEl.lastElementChild?.remove();
            }
        }

        if (resetTimer) {
            clearTimeout(resetTimer);
        }
        resetTimer = setTimeout(() => {
            card.classList.remove('kiosk-state-in', 'kiosk-state-out', 'kiosk-state-duplicate', 'kiosk-state-denied');
            if (badgeEl) badgeEl.textContent = 'READY';
            if (nameEl) nameEl.textContent = 'Scan your QR ID card';
            if (msgEl) msgEl.textContent = 'I-scan ang iyong ID card sa scanner.';
        }, 3500);
    };

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const token = input?.value.trim() || '';
        if (!token || !scanUrl) {
            return;
        }
        if (input) {
            input.value = '';
        }

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ token }),
            });
            const payload = await response.json();
            showResult(payload);
        } catch {
            showResult({
                result: 'DENIED',
                employee_name: 'Connection error',
                message: 'Could not reach the server. Please try again.',
            });
        } finally {
            keepFocus();
        }
    });
}

initQrPreview();
initKioskScanner();
