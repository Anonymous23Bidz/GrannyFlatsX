function initGxfMenus() {
    const desktopHover = window.matchMedia('(hover: hover) and (min-width: 1025px)');
    const MOBILE_MAX = 1200;

    document.querySelectorAll('.gxf-mega-nav').forEach(nav => {
        if (nav.dataset.menuInitialized === 'true') return;
        nav.dataset.menuInitialized = 'true';

        const header = nav.closest('.e-con') || nav.parentElement;
        const menuTrigger = header.querySelector('#open-menu');
        const closeTrigger = header.querySelector('#close-menu');
        const items = nav.querySelectorAll('.gxf-top-item.has-mega');
        const menuList = nav.querySelector('.gxf-top-menu');

        // Marks where the nav lives, so it can be put back after being moved to <body>
        const placeholder = document.createComment('gxf-nav-placeholder');
        nav.before(placeholder);
        let restoreTimer = null;

        function closeSubmenus(except = null) {
            items.forEach(item => {
                if (item !== except) {
                    item.classList.remove('is-open');
                    item.querySelector('.gxf-top-trigger')
                        ?.setAttribute('aria-expanded', 'false');
                }
            });
        }

        function updateMenuTop() {
            if (!menuList) return;
            const bottom = Math.round(header.getBoundingClientRect().bottom);
            const top = bottom > 0 ? bottom : 120;
            menuList.style.setProperty('--gxf-menu-top', top + 'px');
        }

        function restoreNav() {
            if (nav.parentNode === document.body && placeholder.parentNode) {
                placeholder.after(nav);
            }
        }

        function setMenuState(isOpen) {
            const isMobile = window.innerWidth <= MOBILE_MAX;
            clearTimeout(restoreTimer);

            if (isOpen && isMobile) {
                updateMenuTop();
                // Escape any Elementor parent with transform/filter that breaks position: fixed
                if (nav.parentNode !== document.body) document.body.appendChild(nav);
            } else if (nav.parentNode === document.body) {
                if (isMobile) {
                    // wait for the fade-out to finish, then put it back
                    restoreTimer = setTimeout(() => {
                        if (!nav.classList.contains('mobile-open')) restoreNav();
                    }, 350);
                } else {
                    restoreNav();
                }
            }

            const open = isOpen && isMobile;

            nav.classList.toggle('mobile-open', open);
            document.documentElement.classList.toggle('gxf-submenu-open', open);
            document.body.classList.toggle('gxf-submenu-open', open);

            if (menuTrigger) {
                menuTrigger.classList.toggle('menu-icon-hidden', open);
                menuTrigger.setAttribute('aria-expanded', String(open));
                menuTrigger.setAttribute(
                    'aria-label',
                    open ? 'Close navigation menu' : 'Open navigation menu'
                );
            }

            closeTrigger?.classList.toggle('menu-icon-visible', open);

            if (!open) closeSubmenus();
        }

        items.forEach(item => {
            const trigger = item.querySelector('.gxf-top-trigger');
            if (!trigger) return;

            item.addEventListener('mouseenter', () => {
                if (!desktopHover.matches) return;
                closeSubmenus(item);
                item.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            });

            item.addEventListener('mouseleave', () => {
                if (!desktopHover.matches) return;
                item.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            });

            trigger.addEventListener('click', event => {
                if (desktopHover.matches) return;

                event.preventDefault();

                const isOpen = item.classList.contains('is-open');
                closeSubmenus();

                if (!isOpen) {
                    item.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                } else {
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });

            trigger.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    trigger.click();
                }
            });
        });

        menuTrigger?.addEventListener('click', event => {
            event.preventDefault();
            setMenuState(true);
        });

        closeTrigger?.addEventListener('click', event => {
            event.preventDefault();
            setMenuState(false);
        });

        // Close the mobile menu when a link inside it is tapped
        nav.addEventListener('click', event => {
            const link = event.target.closest('a');
            if (link && nav.classList.contains('mobile-open')) {
                setMenuState(false);
            }
        });

        // Tap outside
        document.addEventListener('click', event => {
            if (
                nav.contains(event.target) ||
                menuTrigger?.contains(event.target) ||
                closeTrigger?.contains(event.target)
            ) {
                return;
            }

            if (nav.classList.contains('mobile-open')) {
                setMenuState(false);
            } else {
                closeSubmenus();
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') setMenuState(false);
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > MOBILE_MAX) {
                setMenuState(false);
            } else if (nav.classList.contains('mobile-open')) {
                updateMenuTop();
            }
        });

        setMenuState(false);
    });
}

function toggleAppointmentButton() {
    document.querySelectorAll('.gxf-top-menu').forEach(menu => {
        menu.querySelectorAll(
            '.gxf-top-link.form-btn.primary-btn, .gxf-top-link.form-btn.outline-primary'
        ).forEach(link => {
            const listItem = link.closest('li.gxf-top-item');
            if (listItem) {
                listItem.style.display = window.innerWidth > 1200 ? 'none' : '';
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGxfMenus, { once: true });
    document.addEventListener('DOMContentLoaded', toggleAppointmentButton, { once: true });
} else {
    initGxfMenus();
    toggleAppointmentButton();
}

window.addEventListener('resize', toggleAppointmentButton);


// Blog Post Navigation TOC
(function () {
    function buildToc() {
        const tocList = document.querySelector('#dynamic-guide-toc .toc-list');
        if (!tocList) return false;

        const contentArea = document.querySelector('.elementor-widget-theme-post-content') ||
            document.querySelector('.elementor-post__content') ||
            document.querySelector('.entry-content') ||
            document.body;

        const headings = contentArea.querySelectorAll('h2');
        if (headings.length === 0) return false;

        tocList.innerHTML = '';
        let count = 1;
        const linksMap = [];

        headings.forEach((heading) => {
            const innerSpan = heading.querySelector('[id]');
            let elementId = heading.id || (innerSpan ? innerSpan.id : null);

            if (!elementId) {
                const cleanSlug = heading.textContent
                    .trim()
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');

                elementId = `toc-sec-${cleanSlug}`;
                heading.setAttribute('id', elementId);
            }

            // Truncate to first 4 words
            const fullText = heading.textContent.trim();
            const words = fullText.split(/\s+/);
            const headingText = words.slice(0, 4).join(' ');

            const itemNumber = String(count).padStart(2, '0');
            count++;

            const listItem = document.createElement('li');
            listItem.innerHTML = `
                <a href="#${elementId}" class="toc-link" data-target="${elementId}">
                    <span class="toc-number">${itemNumber}</span>
                    <span class="toc-title">${headingText}</span>
                </a>
            `;

            const linkElement = listItem.querySelector('a');

            // Smooth scroll click handler
            linkElement.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.getElementById(elementId) || heading;
                if (target) {
                    const headerOffset = 90; // Fixed header height in px
                    const elementPos = target.getBoundingClientRect().top;
                    const offsetPos = elementPos + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPos,
                        behavior: 'smooth'
                    });

                    history.pushState(null, null, `#${elementId}`);
                }
            });

            tocList.appendChild(listItem);
            linksMap.push({ id: elementId, element: linkElement });
        });

        // --- SCROLL SPY (ACTIVE LINK HIGHLIGHTING) ---
        const observerOptions = {
            root: null,
            rootMargin: '-100px 0px -50% 0px',
            threshold: 0
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const activeId = entry.target.getAttribute('id');

                    linksMap.forEach(item => {
                        if (item.id === activeId) {
                            item.element.classList.add('active');
                        } else {
                            item.element.classList.remove('active');
                        }
                    });
                }
            });
        }, observerOptions);

        headings.forEach(heading => observer.observe(heading));

        return true;
    }

    if (!buildToc()) {
        document.addEventListener('DOMContentLoaded', buildToc);
        window.addEventListener('load', buildToc);

        let attempts = 0;
        const interval = setInterval(function () {
            attempts++;
            if (buildToc() || attempts > 15) {
                clearInterval(interval);
            }
        }, 200);
    }
})();