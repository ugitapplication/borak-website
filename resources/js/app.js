const toggle = document.querySelector('[data-mobile-navigation-toggle]');
const panel = document.getElementById('site-mobile-navigation');

if (toggle && panel) {
    const openIcon = toggle.querySelector('[data-mobile-navigation-icon="open"]');
    const closeIcon = toggle.querySelector('[data-mobile-navigation-icon="close"]');
    const closeButton = panel.querySelector('[data-mobile-navigation-close]');
    const focusableSelector = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

    let lastFocusedElement = null;

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        openIcon?.classList.toggle('hidden', open);
        closeIcon?.classList.toggle('hidden', !open);
        document.body.dataset.mobileNavOpen = String(open);

        if (open) {
            lastFocusedElement = document.activeElement;
            panel.querySelector(focusableSelector)?.focus();
        } else if (lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    const trapFocus = (event) => {
        if (event.key !== 'Tab' || panel.hidden) {
            return;
        }

        const focusables = Array.from(panel.querySelectorAll(focusableSelector))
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

    toggle.addEventListener('click', () => {
        setOpen(panel.hidden);
    });

    closeButton?.addEventListener('click', () => {
        setOpen(false);
    });

    panel.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    panel.addEventListener('keydown', trapFocus);

    window.matchMedia('(min-width: 48rem)').addEventListener('change', (event) => {
        if (event.matches && !panel.hidden) {
            setOpen(false);
        }
    });
}

/*
 * Desktop primary navigation: keyboard-operable dropdowns.
 *
 * Each top-level item opens its submenu on hover/focus and closes on blur.
 * Arrow keys move between sibling items, Escape closes the submenu and
 * returns focus to the trigger.
 */
const primaryNav = document.querySelector('.primary-nav');

if (primaryNav) {
    const items = Array.from(primaryNav.querySelectorAll('[data-nav-item]'));

    items.forEach((item) => {
        const trigger = item.querySelector('[data-nav-trigger]');
        const submenu = item.querySelector('[data-nav-submenu]');

        if (!trigger || !submenu) {
            return;
        }

        const open = () => item.setAttribute('data-open', 'true');
        const close = () => item.removeAttribute('data-open');
        const isOpen = () => item.getAttribute('data-open') === 'true';

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) {
                event.preventDefault();
                close();
                trigger.focus();
            }

            if (event.key === 'ArrowDown' && !isOpen()) {
                event.preventDefault();
                open();
                submenu.querySelector('a')?.focus();
            }
        });

        submenu.addEventListener('keydown', (event) => {
            const links = Array.from(submenu.querySelectorAll('a'));

            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                trigger.focus();

                return;
            }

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

        item.addEventListener('focusout', (event) => {
            // Defer so focus moving to a submenu item does not close early.
            requestAnimationFrame(() => {
                if (!item.contains(document.activeElement)) {
                    close();
                }
            });
        });
    });
}

/*
 * Close any open mobile navigation when the viewport becomes large enough
 * to show the desktop primary navigation.
 */
window.matchMedia('(min-width: 48rem)').addEventListener('change', (event) => {
    if (event.matches && !panel?.hidden) {
        panel.hidden = true;
        toggle?.setAttribute('aria-expanded', 'false');
        document.body.dataset.mobileNavOpen = 'false';
    }
});
