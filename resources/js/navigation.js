document.querySelectorAll('details.mobile-nav').forEach((menu) => {
    menu.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('nav a')) {
            menu.open = false;
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary')?.focus();
        }
    });
});

const landingHeader = document.querySelector('.landing-header');

if (landingHeader instanceof HTMLElement) {
    let previousScrollY = window.scrollY;
    let directionDistance = 0;
    let scrollDirection = 0;
    let frameScheduled = false;

    const updateHeaderVisibility = () => {
        const currentScrollY = Math.max(window.scrollY, 0);
        const delta = currentScrollY - previousScrollY;
        const direction = Math.sign(delta);

        if (currentScrollY <= landingHeader.offsetHeight) {
            landingHeader.classList.remove('is-hidden');
            directionDistance = 0;
            scrollDirection = 0;
        } else if (direction !== 0) {
            if (direction !== scrollDirection) {
                directionDistance = 0;
                scrollDirection = direction;
            }

            directionDistance += delta;

            if (Math.abs(directionDistance) >= 6) {
                if (directionDistance > 0) {
                    const menuIsOpen = window.matchMedia('(max-width: 760px)').matches
                        && landingHeader.querySelector('.mobile-nav[open]');
                    const keyboardFocusIsInHeader = landingHeader.querySelector(':focus-visible');

                    if (!menuIsOpen && !keyboardFocusIsInHeader) {
                        landingHeader.classList.add('is-hidden');
                    }
                } else {
                    landingHeader.classList.remove('is-hidden');
                }

                directionDistance = 0;
            }
        }

        previousScrollY = currentScrollY;
        frameScheduled = false;
    };

    window.addEventListener('scroll', () => {
        if (frameScheduled) {
            return;
        }

        frameScheduled = true;
        window.requestAnimationFrame(updateHeaderVisibility);
    }, { passive: true });
}

const topbarClockEl = document.querySelector('[data-topbar-clock]');
const topbarDateEl = document.querySelector('[data-topbar-date]');
if (topbarClockEl || topbarDateEl) {
    const updateTopbarTime = () => {
        const now = new Date();
        if (topbarClockEl) {
            topbarClockEl.textContent = now.toLocaleTimeString('en-GB', {
                timeZone: 'Asia/Manila',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });
        }
        if (topbarDateEl) {
            topbarDateEl.textContent = now.toLocaleDateString('en-US', {
                timeZone: 'Asia/Manila',
                weekday: 'long',
                month: 'long',
                day: 'numeric',
                year: 'numeric',
            });
        }
    };
    updateTopbarTime();
    setInterval(updateTopbarTime, 1000);
}

const timeoutDialog = document.querySelector('[data-session-timeout-dialog]');
if (timeoutDialog instanceof HTMLDialogElement) {
    const totalIdleMs = Number(timeoutDialog.getAttribute('data-idle-ms') || 900000);
    const warningMs = Number(timeoutDialog.getAttribute('data-warning-ms') || 10000);
    const pingUrl = timeoutDialog.getAttribute('data-ping-url') || '';
    const countdownEl = timeoutDialog.querySelector('[data-session-countdown]');
    const progressEl = timeoutDialog.querySelector('[data-session-progress]');
    const progressWrapEl = timeoutDialog.querySelector('[data-session-progress-wrap]');
    const keepBtn = timeoutDialog.querySelector('[data-session-keep]');
    const logoutBtn = timeoutDialog.querySelector('[data-session-logout]');
    const logoutForm = document.getElementById('session-auto-logout-form');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let idleTimer = null;
    let countdownInterval = null;
    let warningOpen = false;

    const triggerLogout = () => {
        if (countdownInterval) clearInterval(countdownInterval);
        if (idleTimer) clearTimeout(idleTimer);
        if (logoutForm instanceof HTMLFormElement) {
            logoutForm.submit();
        }
    };

    const openWarning = () => {
        if (warningOpen) return;
        warningOpen = true;
        const startTime = Date.now();

        if (progressEl instanceof HTMLElement) {
            progressEl.style.width = '100%';
        }
        if (countdownEl) {
            countdownEl.textContent = String(Math.ceil(warningMs / 1000));
        }

        if (!timeoutDialog.open) {
            timeoutDialog.showModal();
        }

        countdownInterval = setInterval(() => {
            const elapsed = Date.now() - startTime;
            const remainingMs = Math.max(warningMs - elapsed, 0);
            const remainingSec = Math.ceil(remainingMs / 1000);
            const pct = Math.max((remainingMs / warningMs) * 100, 0);

            if (countdownEl) {
                countdownEl.textContent = String(remainingSec);
            }
            if (progressEl instanceof HTMLElement) {
                progressEl.style.width = `${pct}%`;
            }
            if (progressWrapEl) {
                progressWrapEl.setAttribute('aria-valuenow', String(remainingSec));
            }

            if (remainingMs <= 0) {
                triggerLogout();
            }
        }, 50);
    };

    const resetIdleTimer = () => {
        if (warningOpen) return;
        if (idleTimer) clearTimeout(idleTimer);
        const delayBeforeWarning = Math.max(totalIdleMs - warningMs, 1000);
        idleTimer = setTimeout(openWarning, delayBeforeWarning);
    };

    keepBtn?.addEventListener('click', async () => {
        if (countdownInterval) clearInterval(countdownInterval);
        warningOpen = false;
        if (timeoutDialog.open) timeoutDialog.close();

        if (pingUrl) {
            try {
                await fetch(pingUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
            } catch {
                // Keep local timer reset even on transient error
            }
        }
        resetIdleTimer();
    });

    logoutBtn?.addEventListener('click', triggerLogout);

    timeoutDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
    });

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((evt) => {
        document.addEventListener(evt, resetIdleTimer, { passive: true });
    });

    resetIdleTimer();
}

const notifyDropdown = document.querySelector('.topbar-notify-dropdown');
if (notifyDropdown instanceof HTMLDetailsElement) {
    document.addEventListener('click', (event) => {
        if (notifyDropdown.open && event.target instanceof Node && !notifyDropdown.contains(event.target)) {
            notifyDropdown.open = false;
        }
    });
}

document.querySelectorAll('.app-layout--floating .sidebar, .app-layout--floating .workspace, .employee-table-wrap').forEach((el) => {
    let scrollTimer = null;
    el.addEventListener('scroll', () => {
        el.classList.add('is-scrolling');
        if (scrollTimer) clearTimeout(scrollTimer);
        scrollTimer = setTimeout(() => {
            el.classList.remove('is-scrolling');
        }, 900);
    }, { passive: true });
});
