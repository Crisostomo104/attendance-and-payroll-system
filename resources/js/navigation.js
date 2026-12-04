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
