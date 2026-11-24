/*
 * Public site header: scrolled state, mega menus and the full-screen
 * menu overlay. Vanilla JS, no framework — the same behaviour as the
 * reference design's Header / MenuOverlay components.
 */

const header = document.querySelector('[data-site-header]');
const isOverlayHeader = header?.classList.contains('site-header--overlay') ?? false;

let openMegaKey = null;

/*
 * The header goes solid once scrolled past 32px (overlay pages only) or
 * while a mega menu is open. Inner pages are solid from the start.
 *
 * The condense is scroll-linked, not a binary flip: --condense grows from
 * 0 to 1 over the first 120px of scrolling, so the bar and logo shrink
 * gradually with the scroll instead of snapping smaller at a threshold.
 * Reduced motion keeps the full-size header.
 */
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const refreshHeaderSolid = () => {
    if (!header) {
        return;
    }

    if (!prefersReducedMotion) {
        header.style.setProperty('--condense', Math.min(window.scrollY / 120, 1).toFixed(3));
    }

    if (!isOverlayHeader) {
        return;
    }

    header.dataset.solid = String(window.scrollY > 32 || openMegaKey !== null);
};

window.addEventListener('scroll', refreshHeaderSolid, { passive: true });
refreshHeaderSolid();

/*
 * Desktop mega menus: hover intent (60ms to open, 140ms to close),
 * keyboard-operable triggers, Escape closes and returns focus.
 */
const primaryNav = document.querySelector('[data-primary-nav]');

let closeMegaMenus = () => {};

if (primaryNav && header) {
    const items = Array.from(primaryNav.querySelectorAll('[data-mega-item]'));
    let showTimer = null;
    let hideTimer = null;

    const clearTimers = () => {
        window.clearTimeout(showTimer);
        window.clearTimeout(hideTimer);
    };

    const closeAll = () => {
        openMegaKey = null;

        items.forEach((item) => {
            const key = item.getAttribute('data-mega-item');
            const panel = primaryNav.querySelector(`[data-mega-panel="${key}"]`);
            const trigger = item.querySelector('[data-mega-trigger]');

            item.removeAttribute('data-open');
            panel?.setAttribute('data-active', 'false');
            panel?.setAttribute('aria-hidden', 'true');
            trigger?.setAttribute('aria-expanded', 'false');
        });

        refreshHeaderSolid();
    };

    closeMegaMenus = closeAll;

    const open = (key) => {
        closeAll();
        openMegaKey = key;

        const item = primaryNav.querySelector(`[data-mega-item="${key}"]`);
        const panel = primaryNav.querySelector(`[data-mega-panel="${key}"]`);
        const trigger = item?.querySelector('[data-mega-trigger]');

        item?.setAttribute('data-open', 'true');
        panel?.setAttribute('data-active', 'true');
        panel?.setAttribute('aria-hidden', 'false');
        trigger?.setAttribute('aria-expanded', 'true');

        refreshHeaderSolid();
    };

    items.forEach((item) => {
        const key = item.getAttribute('data-mega-item');
        const trigger = item.querySelector('[data-mega-trigger]');
        const panel = primaryNav.querySelector(`[data-mega-panel="${key}"]`);

        if (!trigger || !panel) {
            return;
        }

        const scheduleOpen = () => {
            clearTimers();
            showTimer = window.setTimeout(() => open(key), 60);
        };

        const scheduleClose = () => {
            clearTimers();
            hideTimer = window.setTimeout(() => {
                if (openMegaKey === key) {
                    closeAll();
                }
            }, 140);
        };

        item.addEventListener('mouseenter', scheduleOpen);
        item.addEventListener('mouseleave', scheduleClose);
        panel.addEventListener('mouseenter', clearTimers);
        panel.addEventListener('mouseleave', scheduleClose);

        trigger.addEventListener('focus', scheduleOpen);

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && openMegaKey === key) {
                event.preventDefault();
                closeAll();
                trigger.focus();
            }

            if (event.key === 'ArrowDown' && openMegaKey !== key) {
                event.preventDefault();
                open(key);
                panel.querySelector('a')?.focus();
            }
        });

        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeAll();
                trigger.focus();

                return;
            }

            const links = Array.from(panel.querySelectorAll('a'));

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                links[links.indexOf(document.activeElement) + 1]?.focus();
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                const index = links.indexOf(document.activeElement);
                links[index - 1]?.focus();
            }
        });

        item.addEventListener('focusout', () => {
            // Defer so focus moving to a panel link does not close early.
            requestAnimationFrame(() => {
                if (!item.contains(document.activeElement)) {
                    scheduleClose();
                }
            });
        });
    });
}

/*
 * Menu overlay: full-screen menu with focus trap, Escape to close,
 * expandable sections, and body scroll lock while open.
 */
const overlay = document.getElementById('site-menu-overlay');
const menuOpenButton = document.querySelector('[data-menu-open]');

if (overlay && menuOpenButton) {
    const closeButton = overlay.querySelector('[data-menu-close]');
    const focusableSelector = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

    let lastFocusedElement = null;

    const isOpen = () => overlay.dataset.open === 'true';

    const setOpen = (open) => {
        overlay.dataset.open = String(open);
        overlay.setAttribute('aria-hidden', String(!open));
        menuOpenButton.setAttribute('aria-expanded', String(open));
        document.body.dataset.menuOpen = String(open);

        if (open) {
            closeMegaMenus();
            lastFocusedElement = document.activeElement;
            overlay.querySelector(focusableSelector)?.focus();
        } else if (lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    const trapFocus = (event) => {
        if (event.key !== 'Tab' || !isOpen()) {
            return;
        }

        const focusables = Array.from(overlay.querySelectorAll(focusableSelector))
            .filter((element) => element.offsetParent !== null);

        if (focusables.length === 0) {
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    };

    menuOpenButton.addEventListener('click', () => {
        setOpen(true);
    });

    closeButton?.addEventListener('click', () => {
        setOpen(false);
    });

    overlay.addEventListener('click', (event) => {
        if (event.target.closest('[data-menu-close-link]')) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
            menuOpenButton.focus();
        }
    });

    overlay.addEventListener('keydown', trapFocus);

    overlay.querySelectorAll('[data-menu-expand]').forEach((button) => {
        button.addEventListener('click', () => {
            const section = button.closest('[data-menu-section]');
            const expanded = section?.getAttribute('data-expanded') === 'true';

            section?.setAttribute('data-expanded', String(!expanded));
            button.setAttribute('aria-expanded', String(!expanded));
            button.setAttribute(
                'aria-label',
                (button.getAttribute('aria-label') ?? '').replace(
                    expanded ? 'Hide' : 'Show',
                    expanded ? 'Show' : 'Hide',
                ),
            );
        });
    });
}

/*
 * Scroll reveal: block sections below the fold fade and rise into view as
 * they enter the viewport (the reference design's Reveal). Every block
 * section gets data-reveal except the first on the page, which is above
 * the fold and already visible. Inner elements may carry their own
 * data-reveal in the server markup (with a --reveal-delay for stagger).
 * The html.js gate in <head> means the hidden state only applies when
 * this script runs; without JS everything stays visible.
 */
if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -8% 0px' },
    );

    document.querySelectorAll('main [data-block-uuid]').forEach((section, index) => {
        if (index === 0) {
            return;
        }

        // The search bar sits inside the hero's bottom edge, so it is
        // part of the hero composition: it must be visible on load, not
        // hidden until scrolled. Its peek above the fold is also below
        // the observer's -8% root margin, so it would never reveal here.
        if (section.querySelector('form[role="search"]') !== null) {
            return;
        }

        section.setAttribute('data-reveal', '');
        revealObserver.observe(section);
    });

    document.querySelectorAll('main [data-reveal]:not([data-block-uuid])').forEach((element) => {
        revealObserver.observe(element);
    });

    // The premium motion utilities share the same observer: masked
    // headline words, clip-revealing images and the timeline draw all
    // reveal once, when they enter the viewport.
    document.querySelectorAll('main [data-word-reveal], main [data-clip-reveal], main [data-timeline]').forEach((element) => {
        revealObserver.observe(element);
    });
}

/*
 * Subtle parallax: [data-parallax] elements drift against the scroll
 * (desktop fine pointers only). One rAF-throttled scroll listener for
 * the whole page; elements outside the viewport are skipped. The inner
 * element carries a 1.12 scale so the drift never exposes an edge.
 */
if (!prefersReducedMotion && window.matchMedia('(pointer: fine)').matches) {
    const parallaxElements = Array.from(document.querySelectorAll('[data-parallax]'));

    if (parallaxElements.length > 0) {
        let parallaxTicking = false;

        const updateParallax = () => {
            parallaxTicking = false;

            const viewportCenter = window.innerHeight / 2;

            parallaxElements.forEach((element) => {
                const rect = element.getBoundingClientRect();

                if (rect.bottom < 0 || rect.top > window.innerHeight) {
                    return;
                }

                const factor = Number.parseFloat(element.getAttribute('data-parallax') ?? '0.05') || 0.05;
                const offset = (rect.top + rect.height / 2 - viewportCenter) * factor;

                element.style.transform = `translateY(${offset.toFixed(1)}px) scale(1.12)`;
            });
        };

        const scheduleParallax = () => {
            if (!parallaxTicking) {
                parallaxTicking = true;
                requestAnimationFrame(updateParallax);
            }
        };

        window.addEventListener('scroll', scheduleParallax, { passive: true });
        window.addEventListener('resize', scheduleParallax);
        updateParallax();
    }
}
