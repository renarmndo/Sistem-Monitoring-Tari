import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Progressive scroll-reveal observer for luxury landing editorial sections
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js-motion');

    const initRevealObserver = () => {
        const elements = document.querySelectorAll('[data-reveal]');
        if (!elements.length) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            {
                threshold: 0.12,
                rootMargin: '0px 0px -36px 0px',
            }
        );

        elements.forEach((el) => observer.observe(el));
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRevealObserver);
    } else {
        initRevealObserver();
    }
}
