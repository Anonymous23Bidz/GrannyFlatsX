// components/fade-up.js
document.documentElement.classList.add('js');

const STAGGER = 160;

const items = document.querySelectorAll('.fade-up, .fade-up-group > *');

const finish = el => {
    el.style.transitionDelay = '';
    el.classList.add('fade-done');
};

const show = (el, delay) => {
    el.style.transitionDelay = delay ? `${delay}ms` : '';
    el.classList.add('in-view');

    const onEnd = e => {
        if (e.target !== el || e.propertyName !== 'opacity') return;
        el.removeEventListener('transitionend', onEnd);
        finish(el);
    };
    el.addEventListener('transitionend', onEnd);
};

if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    items.forEach(finish);
} else if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
        entries => {
            const counts = new Map();

            entries.forEach(entry => {
                if (!entry.isIntersecting) return;

                const el = entry.target;
                const parent = el.parentElement;
                const inGroup = parent && parent.classList.contains('fade-up-group');
                const index = inGroup ? counts.get(parent) || 0 : 0;

                if (inGroup) counts.set(parent, index + 1);

                show(el, index * STAGGER);
                observer.unobserve(el);
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -8% 0px' }
    );

    items.forEach(el => observer.observe(el));
} else {
    items.forEach(finish);
}