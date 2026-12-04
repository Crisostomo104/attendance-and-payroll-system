const sections = document.querySelectorAll([
    '.pt-hero',
    '#how-it-works',
    '#platform',
    '#principles',
    '#faq',
].join(', '));

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (sections.length && 'IntersectionObserver' in window && !prefersReducedMotion) {
    sections.forEach((section) => section.classList.add('reveal'));

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('reveal-visible');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.06, rootMargin: '0px 0px -24px 0px' }
    );

    sections.forEach((section) => observer.observe(section));
}

const scrollStorageKey = 'paytrust.landing.scrollY.v1';

if ('scrollRestoration' in window.history) {
    window.history.scrollRestoration = 'manual';
}

const saveScrollPosition = () => {
    try {
        sessionStorage.setItem(scrollStorageKey, String(Math.max(window.scrollY, 0)));
    } catch {
        // Ignore storage errors in restricted contexts.
    }
};

window.addEventListener('pagehide', saveScrollPosition);
window.addEventListener('beforeunload', saveScrollPosition);

const hash = window.location.hash;
let hashTarget = null;

if (hash && hash.length > 1) {
    try {
        hashTarget = document.querySelector(hash);
    } catch {
        hashTarget = null;
    }
}

let savedScrollY = 0;
try {
    const raw = sessionStorage.getItem(scrollStorageKey);
    const parsed = raw !== null ? Number.parseFloat(raw) : 0;
    if (Number.isFinite(parsed) && parsed > 0) {
        savedScrollY = parsed;
    }
} catch {
    savedScrollY = 0;
}

if (hashTarget instanceof HTMLElement || savedScrollY > 0) {
    window.scrollTo({ top: 0, left: 0, behavior: 'auto' });

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            const behavior = prefersReducedMotion ? 'auto' : 'smooth';

            if (hashTarget instanceof HTMLElement) {
                hashTarget.scrollIntoView({ behavior, block: 'start' });
            } else if (savedScrollY > 0) {
                window.scrollTo({ top: savedScrollY, left: 0, behavior });
            }
        });
    });
}
