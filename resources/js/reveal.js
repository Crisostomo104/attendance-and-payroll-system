const sections = document.querySelectorAll([
    '.pt-hero',
    '#how-it-works',
    '#platform',
    '#principles',
    '#faq',
].join(', '));

if (sections.length && 'IntersectionObserver' in window) {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!prefersReducedMotion) {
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
}
