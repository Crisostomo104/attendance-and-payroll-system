const faqItems = Array.from(document.querySelectorAll('.pt-faq-item'));

if (faqItems.length) {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const activeAnimations = new WeakMap();

    const cancelAnimation = (answer) => {
        const running = activeAnimations.get(answer);
        if (running) {
            running.cancel();
            activeAnimations.delete(answer);
        }
    };

    const closeItem = (item) => {
        if (!item.open) {
            return;
        }

        const answer = item.querySelector('.pt-faq-answer');
        if (!(answer instanceof HTMLElement) || prefersReducedMotion.matches || typeof answer.animate !== 'function') {
            item.classList.remove('is-closing');
            item.open = false;
            return;
        }

        cancelAnimation(answer);
        item.classList.add('is-closing');

        const startHeight = answer.getBoundingClientRect().height;
        const anim = answer.animate(
            [
                { height: `${startHeight}px`, opacity: 1 },
                { height: '0px', opacity: 0 },
            ],
            {
                duration: 240,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            }
        );

        activeAnimations.set(answer, anim);

        anim.addEventListener('finish', () => {
            if (activeAnimations.get(answer) === anim) {
                activeAnimations.delete(answer);
            }
            item.open = false;
            item.classList.remove('is-closing');
        }, { once: true });

        anim.addEventListener('cancel', () => {
            if (activeAnimations.get(answer) === anim) {
                activeAnimations.delete(answer);
            }
        }, { once: true });
    };

    const openItem = (item) => {
        faqItems.forEach((other) => {
            if (other !== item && other.open) {
                closeItem(other);
            }
        });

        const answer = item.querySelector('.pt-faq-answer');
        item.classList.remove('is-closing');
        item.open = true;

        if (!(answer instanceof HTMLElement) || prefersReducedMotion.matches || typeof answer.animate !== 'function') {
            return;
        }

        cancelAnimation(answer);
        const targetHeight = answer.scrollHeight;
        const anim = answer.animate(
            [
                { height: '0px', opacity: 0 },
                { height: `${targetHeight}px`, opacity: 1 },
            ],
            {
                duration: 280,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            }
        );

        activeAnimations.set(answer, anim);

        anim.addEventListener('finish', () => {
            if (activeAnimations.get(answer) === anim) {
                activeAnimations.delete(answer);
            }
        }, { once: true });

        anim.addEventListener('cancel', () => {
            if (activeAnimations.get(answer) === anim) {
                activeAnimations.delete(answer);
            }
        }, { once: true });
    };

    faqItems.forEach((item) => {
        const summary = item.querySelector('summary');
        if (!(summary instanceof HTMLElement)) {
            return;
        }

        summary.addEventListener('click', (event) => {
            event.preventDefault();

            if (item.open && !item.classList.contains('is-closing')) {
                closeItem(item);
            } else {
                openItem(item);
            }
        });
    });
}
