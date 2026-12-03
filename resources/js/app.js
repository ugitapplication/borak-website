/*
 * Public site header: scrolled state, mega menus and the full-screen
 * menu overlay. Vanilla JS, no framework — the same behaviour as the
 * reference design's Header / MenuOverlay components.
 */

import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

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

/*
 * Lenis smooth scrolling (approved 2026-12-03): the wheel/trackpad
 * glide is inertial — the page keeps moving after the wheel stops and
 * settles — with lerp 0.11, matching the design-plan prototype. One
 * instance for the whole page, driven by its own rAF loop (autoRaf);
 * it still emits native scroll events, so the IntersectionObserver
 * reveals, the rAF-throttled parallax, the header condense and the
 * scroll-away header below keep working untouched. Reduced motion gets
 * no Lenis at all: native scrolling stays, and the CSS smooth rule is
 * scoped to html:not(.lenis) so it never double-animates under Lenis.
 * Exposed as window.__lenis so the menu overlay can stop()/start() it
 * and inline page scripts can scroll through it.
 */
let lenis = null;

if (!prefersReducedMotion) {
    lenis = new Lenis({
        lerp: 0.11,
        autoRaf: true,
    });
}

window.__lenis = lenis;

/*
 * In-page anchors glide through Lenis when it is active instead of
 * snapping. Lenis already subtracts the target's scroll-margin-top
 * (leadership and governance anchors use 8.5rem to clear the sticky
 * sub-nav), so the handler only adds the -80 header clearance when the
 * target has no margin of its own. The built-in Lenis `anchors` option
 * is deliberately off — it applies one flat offset and would hide those
 * sections under the sticky nav. The skip link is excluded: keyboard
 * users get the instant jump. Overlay links close the overlay first
 * (the overlay's own handler runs before this document-level one), so
 * Lenis is restarted before the scroll begins.
 */
if (lenis !== null) {
    document.addEventListener('click', (event) => {
        const element = event.target instanceof Element ? event.target : null;
        const link = element?.closest('a[href^="#"]');

        if (!link || link.classList.contains('skip-link')) {
            return;
        }

        const hash = link.getAttribute('href');

        if (!hash || hash.length < 2) {
            return;
        }

        let anchor = null;

        try {
            anchor = document.querySelector(hash);
        } catch {
            return;
        }

        if (!(anchor instanceof HTMLElement)) {
            return;
        }

        event.preventDefault();

        // Lenis already subtracts the target's scroll-margin-top
        // (leadership/governance anchors use 8.5rem to clear the sticky
        // sub-nav), so the handler only adds the -80 header clearance
        // when the target has none of its own — adding it on top would
        // double the margin. The desktop bar is 80px uncondensed and
        // 60px condensed; mobile 64px to 56px.
        const margin = Number.parseFloat(getComputedStyle(anchor).scrollMarginTop) || 0;
        const offset = margin > 0 ? 0 : -80;

        lenis.scrollTo(anchor, { offset, duration: 1.4 });
    });
}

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
 * Scroll-away header: past 200px, scrolling down slides the bar
 * away and scrolling up brings it back, so reading gets the full
 * screen without losing the way back to the navigation. It never
 * hides while a mega menu or the menu overlay is open, and
 * keyboard focus inside the header brings it back immediately.
 * Reduced motion keeps the header permanently in place.
 */
let lastScrollY = window.scrollY;

const setHeaderHidden = (hidden) => {
    if (!header) {
        return;
    }

    header.dataset.hidden = String(hidden);
    document.documentElement.dataset.headerHidden = String(hidden);
};

const refreshHeaderHidden = () => {
    if (!header || prefersReducedMotion) {
        return;
    }

    const y = window.scrollY;
    const blocked = openMegaKey !== null || document.body.dataset.menuOpen === 'true';
    let hidden = header.dataset.hidden === 'true';

    if (blocked || y <= 200) {
        hidden = false;
    } else if (y > lastScrollY + 4) {
        hidden = true;
    } else if (y < lastScrollY - 4) {
        hidden = false;
    }

    setHeaderHidden(hidden);
    lastScrollY = y;
};

window.addEventListener('scroll', refreshHeaderHidden, { passive: true });

header?.addEventListener('focusin', () => {
    setHeaderHidden(false);
});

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
            // Lenis keeps its own scroll target: stop it while the overlay
            // is open so a wheel event cannot drift the page underneath.
            // The body's overflow lock stays as the second lock.
            lenis?.stop();
            lastFocusedElement = document.activeElement;
            overlay.querySelector(focusableSelector)?.focus();
        } else {
            lenis?.start();

            if (lastFocusedElement instanceof HTMLElement) {
                lastFocusedElement.focus();
            }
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
    /*
     * Image entrance: a figure with [data-clip-reveal] only starts its
     * entrance once its image has decoded. Revealing on intersection
     * alone lets the motion play over an empty box on a slow connection,
     * and the image then pops in with no animation. The 2.5s backstop
     * guarantees a hung image never leaves the section blank.
     */
    const revealImageWhenReady = (figure) => {
        const images = Array.from(figure.querySelectorAll('img'));
        const pending = images.filter((img) => !(img.complete && img.naturalWidth > 0));

        if (pending.length === 0) {
            figure.classList.add('is-visible');
            return;
        }

        let revealed = false;

        const reveal = () => {
            if (!revealed) {
                revealed = true;
                figure.classList.add('is-visible');
            }
        };

        pending.forEach((img) => {
            img.addEventListener('load', reveal, { once: true });
            img.addEventListener('error', reveal, { once: true });

            if (typeof img.decode === 'function') {
                img.decode().then(reveal).catch(() => {});
            }
        });

        window.setTimeout(reveal, 2500);
    };

    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                revealObserver.unobserve(entry.target);

                if (entry.target.hasAttribute('data-clip-reveal')) {
                    revealImageWhenReady(entry.target);
                    return;
                }

                entry.target.classList.add('is-visible');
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

        // Sections that compose their own entrance (the intro's
        // decode-gated figures, an editorial's clip-revealing image
        // column and word-masked heading, the doors' staggered panels)
        // are skipped like the search: a section-level rise on top
        // would double the travel.
        if (
            section.classList.contains('intro-section') ||
            section.classList.contains('doors') ||
            section.querySelector('[data-clip-reveal], [data-word-reveal]') !== null
        ) {
            return;
        }

        // The reveal belongs on the section's content, never on the
        // section itself: a section's background must paint the moment
        // the section reaches the screen. Revealing the section faded
        // its background with it, so a dark band scrolled in as blank
        // page and then popped in dark all at once.
        const content = Array.from(section.children).find(
            (child) => child.tagName === 'DIV',
        );
        const revealTarget = content ?? section;

        revealTarget.setAttribute('data-reveal', '');
        revealObserver.observe(revealTarget);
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
 * Three doors: the flex-grow accordion. Hovering (or keyboard-focusing)
 * a panel grows it 1 → 2.1 while its siblings shrink to 0.82, over
 * 0.85s on the shared expo curve (motion.css). Leaving the row — mouse
 * or focus — returns every panel to equal width. Reduced motion skips
 * the toggle entirely, so the panels never change size; without JS
 * there is no toggle at all and every panel stays equal width, fully
 * readable.
 */
if (!prefersReducedMotion) {
    document.querySelectorAll('[data-doors]').forEach((row) => {
        const panels = Array.from(row.querySelectorAll('.doors__panel'));

        const setActive = (activePanel) => {
            panels.forEach((panel) => {
                panel.classList.toggle('door--active', panel === activePanel);
                panel.classList.toggle('door--dimmed', panel !== activePanel);
            });
        };

        const clearActive = () => {
            panels.forEach((panel) => {
                panel.classList.remove('door--active', 'door--dimmed');
            });
        };

        panels.forEach((panel) => {
            panel.addEventListener('mouseenter', () => setActive(panel));
            panel.querySelector('a')?.addEventListener('focus', () => setActive(panel));
        });

        row.addEventListener('mouseleave', clearActive);
        row.addEventListener('focusout', (event) => {
            if (!row.contains(event.relatedTarget)) {
                clearActive();
            }
        });
    });
}

/*
 * Company intro Read more: a [data-read-more] button expands the
 * truncated body beside it. The collapsed height is measured so the
 * expand animates smoothly; without JS the button stays hidden and the
 * full text shows (the clamp lives under html.js in the CSS).
 */
document.querySelectorAll('[data-read-more]').forEach((button) => {
    const body = button.closest('.intro-copy')?.querySelector('[data-truncate]');

    if (!body) {
        return;
    }

    const label = button.querySelector('[data-read-more-label]');

    button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') === 'true';

        if (expanded) {
            body.style.maxHeight = `${body.scrollHeight}px`;
            // Force a reflow so the shrink below animates from full height.
            void body.offsetHeight;
            body.classList.remove('is-expanded');
            body.style.maxHeight = '';
            button.setAttribute('aria-expanded', 'false');

            if (label) {
                label.textContent = button.dataset.labelMore ?? 'Read more';
            }

            return;
        }

        body.style.maxHeight = `${body.scrollHeight}px`;
        body.classList.add('is-expanded');
        button.setAttribute('aria-expanded', 'true');

        if (label) {
            label.textContent = button.dataset.labelLess ?? 'Read less';
        }

        body.addEventListener(
            'transitionend',
            () => {
                if (body.classList.contains('is-expanded')) {
                    body.style.maxHeight = '';
                }
            },
            { once: true },
        );
    });
});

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

/*
 * Homepage hero (Direction B): decode-gated living photograph and the
 * scroll handover to the search section. Both are enhancements only —
 * without JS the photo is static and the headline still rises from its
 * masks (the data-word-reveal observer above); under reduced motion
 * none of them run at all.
 */
if (!prefersReducedMotion) {
    /*
     * Living photograph: the slow zoom-out + pan only starts once the
     * image has decoded, so the motion never plays over an empty frame.
     * Same 2.5s backstop as the decode-gated reveals above.
     */
    const heroPhoto = document.querySelector('[data-hero-photo]');

    if (heroPhoto) {
        let photoReady = false;

        const markPhotoReady = () => {
            if (!photoReady) {
                photoReady = true;
                heroPhoto.classList.add('hero-photo--ready');
            }
        };

        if (heroPhoto.complete && heroPhoto.naturalWidth > 0) {
            markPhotoReady();
        } else {
            heroPhoto.addEventListener('load', markPhotoReady, { once: true });
            heroPhoto.addEventListener('error', markPhotoReady, { once: true });

            if (typeof heroPhoto.decode === 'function') {
                heroPhoto.decode().then(markPhotoReady).catch(() => {});
            }

            window.setTimeout(markPhotoReady, 2500);
        }
    }

    /*
     * Scroll handover: as the hero leaves the viewport its content
     * drifts up and fades a little, handing the eye to the search bar
     * below (the photograph itself drifts via [data-parallax]). One
     * rAF-throttled listener; the effect reverses on scroll-up.
     */
    const heroSection = document.querySelector('[data-hero]');
    const heroContent = heroSection?.querySelector('[data-hero-content]');

    if (heroSection && heroContent) {
        let heroTicking = false;

        const updateHeroHandover = () => {
            heroTicking = false;

            const height = heroSection.offsetHeight || window.innerHeight;
            const progress = Math.min(Math.max(window.scrollY / height, 0), 1);

            heroContent.style.transform = `translateY(${(progress * 48).toFixed(1)}px)`;
            heroContent.style.opacity = (1 - progress * 0.55).toFixed(3);
        };

        const scheduleHeroHandover = () => {
            if (!heroTicking) {
                heroTicking = true;
                requestAnimationFrame(updateHeroHandover);
            }
        };

        window.addEventListener('scroll', scheduleHeroHandover, { passive: true });
        updateHeroHandover();
    }
}
