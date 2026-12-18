
const initTestimonials = wrap => {
    const results = wrap.querySelector('.cp-results');
    const filters = wrap.querySelector('.cp-filters');
    const { ajax, nonce, perPage, requireVideo } = wrap.dataset;

    if (!results || !filters || !ajax || !nonce) return;

    // One state key per filter type.
    const state = {
        page: 1
    };

    filters.querySelectorAll('.cp-pill[data-filter]').forEach(btn => {
        const filter = btn.dataset.filter;

        if (!(filter in state)) {
            state[filter] = '';
        }

        if (btn.classList.contains('is-active')) {
            state[filter] = btn.dataset.value || '';
        }
    });

    // Prevent outdated AJAX responses.
    let requestId = 0;

    const load = async shouldScroll => {
        const currentRequest = ++requestId;

        wrap.classList.add('is-loading');

        try {
            const response = await fetch(ajax, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                credentials: 'same-origin',
                body: new URLSearchParams({
                    action: 'tm_filter',
                    nonce,
                    per_page: perPage,
                    require_video: requireVideo,
                    ...state
                }).toString()
            });

            const res = await response.json();

            if (currentRequest !== requestId) return;

            if (res?.success) {
                results.innerHTML = res.data.html;

                if (shouldScroll) {
                    wrap.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            } else {
                console.error('Testimonials: request failed', res);
            }

        } catch (error) {
            console.error('Testimonials AJAX error:', error);

        } finally {
            if (currentRequest === requestId) {
                wrap.classList.remove('is-loading');
            }
        }
    };

    // Combined filter buttons.
    filters.addEventListener('click', event => {
        const btn = event.target.closest('.cp-pill[data-filter]');

        if (!btn || !filters.contains(btn)) return;

        const filter = btn.dataset.filter;
        const value = btn.dataset.value || '';

        const wasActive = btn.classList.contains('is-active');

        // Find only buttons belonging to the same filter type.
        const sameFilters = filters.querySelectorAll(
            `.cp-pill[data-filter="${filter}"]`
        );

        const hasAllPill = Array.from(sameFilters).some(
            pill => pill.dataset.value === ''
        );

        // Remove active state from the same filter type only.
        sameFilters.forEach(pill => {
            pill.classList.remove('is-active');
        });

        if (wasActive && !hasAllPill) {
            // Clicking an active filter clears it.
            state[filter] = '';
        } else {
            btn.classList.add('is-active');
            state[filter] = value;
        }

        state.page = 1;

        load(false);
    });

    // Pagination.
    results.addEventListener('click', event => {
        const btn = event.target.closest('.cp-pagination button[data-page]');

        if (!btn) return;

        state.page = parseInt(btn.dataset.page, 10) || 1;

        load(true);
    });
};

document.querySelectorAll('.cp-wrap[data-ajax]').forEach(initTestimonials);
