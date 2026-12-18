import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

// The bundle is running: mark the document so the <head>
// reveal-fallback timer (layouts/site.blade.php) never fires on a
// healthy load. If this line never executes, the timer un-hides
// [data-reveal] content and the hero photo after 3s instead.
document.documentElement.classList.add('js-ready');
window.clearTimeout(window.__revealFallbackTimer);

const header = document.querySelector('[data-site-header]');
const isOverlayHeader = header?.classList.contains('site-header--overlay') ?? false;

/*
 * The header goes solid once scrolled past 32px (overlay pages only).
 * Inner pages are solid from the start. The section theme observer
 * below owns data-solid on overlay pages instead (dark section under
 * the header → transparent; light section → solid); this scroll rule
 * is the fallback when a page has no themed sections at all.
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

// Brand loader: while the loader covers the screen, Lenis must not move
// the page underneath it. The loader script restarts Lenis as its exit
// begins; if the loader was gated away before first paint there is
// nothing to stop.
if (lenis !== null && document.getElementById('bre-loader') !== null) {
    lenis.stop();
}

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

/* Collapsed breadcrumbs: the trail shows Home, an expand button and the
   last two segments. One click reveals the hidden middle segments inline
   and removes the button. The button is a real button element, so
   keyboard Enter and Space fire the same click. */
document.addEventListener('click', (event) => {
    const element = event.target instanceof Element ? event.target : null;
    const button = element?.closest('[data-breadcrumb-more]');

    if (!button) {
        return;
    }

    const nav = button.closest('nav[aria-label="Breadcrumb"]');

    if (!nav) {
        return;
    }

    nav.querySelectorAll('[data-breadcrumb-hidden]').forEach((item) => {
        item.hidden = false;
    });

    button.closest('li')?.remove();
});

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

    header.dataset.solid = String(window.scrollY > 32);
};

window.addEventListener('scroll', refreshHeaderSolid, { passive: true });
refreshHeaderSolid();

/*
 * Scroll-away header: past 200px, scrolling down slides the bar
 * away and scrolling up brings it back, so reading gets the full
 * screen without losing the way back to the navigation. It never
 * hides while the menu overlay is open, and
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
    const blocked = document.body.dataset.menuOpen === 'true';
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
 * Book-a-call modal (ERA, Phase 5): every [data-book-call-open] link
 * opens it instead of navigating (without JS the links still go to
 * /contact — the href is the fallback). The form posts to the shared
 * enquiries endpoint with purpose=call and shows its own success state
 * on the JSON answer, no page reload — never the reference template's
 * fake submit. Escape and the backdrop close it; focus is trapped
 * while open and returned to the trigger on close; Lenis stops while
 * the modal is open, like the menu overlay above. Reduced motion
 * keeps every behaviour and drops only the tilt (CSS).
 */
const bookCallModal = document.querySelector('[data-book-call-modal]');

if (bookCallModal) {
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const formWrap = bookCallModal.querySelector('[data-book-call-form-wrap]');
    const successWrap = bookCallModal.querySelector('[data-book-call-success]');
    const form = bookCallModal.querySelector('[data-book-call-form]');
    const errorBox = bookCallModal.querySelector('[data-book-call-errors]');
    const submitButton = bookCallModal.querySelector('[data-book-call-submit]');

    let lastFocusedElement = null;

    const isOpen = () => bookCallModal.dataset.open === 'true';

    const setOpen = (open) => {
        bookCallModal.dataset.open = String(open);
        bookCallModal.setAttribute('aria-hidden', String(!open));
        bookCallModal.hidden = !open;
        document.body.dataset.bookCallOpen = String(open);

        if (open) {
            lenis?.stop();
            lastFocusedElement = document.activeElement;
            form?.querySelector('input[name="name"]')?.focus();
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

        const focusables = Array.from(bookCallModal.querySelectorAll(focusableSelector))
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

    document.querySelectorAll('[data-book-call-open]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();

            // A fresh open always shows the form, never a stale success.
            formWrap?.removeAttribute('hidden');
            successWrap?.setAttribute('hidden', '');
            errorBox?.setAttribute('hidden', '');

            setOpen(true);
        });
    });

    bookCallModal.querySelectorAll('[data-book-call-close]').forEach((button) => {
        button.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
        }
    });

    bookCallModal.addEventListener('keydown', trapFocus);

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submitButton) {
            submitButton.disabled = true;
        }

        errorBox?.setAttribute('hidden', '');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });

            const payload = await response.json().catch(() => null);

            if (!response.ok) {
                const errors = payload?.errors ?? {};
                const firstError = Object.values(errors).flat().find((message) => typeof message === 'string')
                    ?? payload?.message
                    ?? 'Your request could not be sent. Please try again.';

                if (errorBox) {
                    errorBox.textContent = firstError;
                    errorBox.removeAttribute('hidden');
                }

                return;
            }

            form.reset();
            formWrap?.setAttribute('hidden', '');
            successWrap?.removeAttribute('hidden');
            successWrap?.querySelector('button')?.focus();
        } catch {
            if (errorBox) {
                errorBox.textContent = 'Your request could not be sent. Please check your connection and try again.';
                errorBox.removeAttribute('hidden');
            }
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
            }
        }
    });
}

/*
 * Cookie banner (ERA, Phase 5): plain text, Accept and Decline both
 * dismiss it and record the choice in localStorage, so the banner
 * does not return on the next page. Shown only when no choice is
 * stored yet. Never the reference template's opaque .decor overlay.
 */
const cookieBanner = document.querySelector('[data-cookie-banner]');

if (cookieBanner) {
    const storageKey = 'borak-cookie-consent';
    let storedChoice = null;

    try {
        storedChoice = window.localStorage.getItem(storageKey);
    } catch {
        storedChoice = null;
    }

    if (storedChoice === null) {
        cookieBanner.hidden = false;

        // A frame later, so the no-preference entrance transition plays.
        window.requestAnimationFrame(() => {
            cookieBanner.dataset.shown = 'true';
        });
    }

    const recordChoice = (choice) => {
        try {
            window.localStorage.setItem(storageKey, choice);
        } catch {
            // Private mode without storage: the banner simply returns
            // next visit; the choice is still honoured this visit.
        }

        cookieBanner.hidden = true;
    };

    cookieBanner.querySelector('[data-cookie-accept]')?.addEventListener('click', () => {
        recordChoice('accepted');

        // Analytics loads only after an explicit Accept (the loader
        // lives in layouts/site.blade.php, gated on this same choice).
        if (typeof window.__borakLoadAnalytics === 'function') {
            window.__borakLoadAnalytics();
        }
    });
    cookieBanner.querySelector('[data-cookie-decline]')?.addEventListener('click', () => recordChoice('declined'));
}

/*
 * Popup notice (one at a time): a native <dialog> rendered by the
 * layout when a notice is live for this page. It opens once, after the
 * preloader is gone, and never again for that notice once dismissed —
 * the dismissal lives in localStorage under
 * borak-popup-notice-dismissed-<id>. An admin preview
 * (?preview_popup_notice=<id>) always opens and never records a
 * dismissal, so previewing never hides the real notice later.
 * Escape and the backdrop close it; Lenis stops while it is open, like
 * the menu overlay and the book-a-call modal. Reduced motion: the card
 * simply appears (the entrance is scoped to no-preference in
 * motion.css). Without JS the dialog never opens.
 */
const popupDialog = document.querySelector('[data-popup-notice]');

if (popupDialog) {
    const noticeId = popupDialog.dataset.popupNoticeId;
    const isPreview = popupDialog.hasAttribute('data-popup-preview');
    const storageKey = `borak-popup-notice-dismissed-${noticeId}`;

    const dismissed = () => {
        if (isPreview) {
            return false;
        }

        try {
            return window.localStorage.getItem(storageKey) !== null;
        } catch {
            return false;
        }
    };

    const openPopup = () => {
        if (dismissed() || popupDialog.open) {
            return;
        }

        lenis?.stop();
        popupDialog.showModal();
        // The dialog itself takes the focus, not the close button:
        // showModal otherwise focuses the first button, and the
        // browser paints its focus ring on open for every visitor.
        // The dialog's own ring is suppressed in motion.css; a
        // keyboard user tabbing to the close button still gets the
        // standard ring.
        popupDialog.focus();
    };

    const closePopup = () => {
        if (popupDialog.open) {
            popupDialog.close();
        }
    };

    // The native dialog fires `close` for every way out — the close
    // button, Escape, and the backdrop click below — so the dismissal
    // and the Lenis restart live here, once.
    popupDialog.addEventListener('close', () => {
        lenis?.start();

        if (isPreview) {
            return;
        }

        try {
            window.localStorage.setItem(storageKey, '1');
        } catch {
            // Private mode without storage: the popup simply returns
            // next visit; the dismissal still holds for this visit.
        }
    });

    // A click on the dialog itself (not its content) is a backdrop
    // click: a native <dialog> has no backdrop element to listen on.
    popupDialog.addEventListener('click', (event) => {
        if (event.target === popupDialog) {
            closePopup();
        }
    });

    popupDialog.querySelector('[data-popup-notice-close]')?.addEventListener('click', closePopup);

    if (! dismissed()) {
        // Never on top of the loader: wait until #bre-loader is gone.
        // The loader removes itself when it finishes; on pages where it
        // never shows (or already removed itself during parse) there is
        // nothing to wait for. The 5s backstop covers a loader that
        // somehow never leaves.
        const loader = document.getElementById('bre-loader');

        if (loader === null) {
            window.setTimeout(openPopup, 300);
        } else {
            let opened = false;
            const openOnce = () => {
                if (opened) {
                    return;
                }

                opened = true;
                window.setTimeout(openPopup, 300);
            };

            new MutationObserver((mutations, observer) => {
                if (! document.body.contains(loader)) {
                    observer.disconnect();
                    openOnce();
                }
            }).observe(document.body, { childList: true, subtree: true });

            window.setTimeout(openOnce, 5000);
        }
    }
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

    const REVEAL_RATIO = 0.15;

    const revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                // The threshold measures the target against its own height, so
                // a target taller than the viewport can never reach 15%: long
                // legal text (6,000px+, /privacy and /cookies) or one long
                // rich-text block stayed at opacity 0 forever, i.e. the page
                // looked blank. Tall targets reveal as soon as they enter;
                // everything else keeps the measured threshold.
                const tallerThanViewport =
                    entry.boundingClientRect.height > window.innerHeight;

                if (!tallerThanViewport && entry.intersectionRatio < REVEAL_RATIO) {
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
        { threshold: [0, REVEAL_RATIO], rootMargin: '0px 0px -8% 0px' },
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

    /*
     * Clip-path reveal: an element whose hidden state is a clip-path
     * (the Final CTA panel) can never intersect its own observer — the
     * clip makes its visible area zero, so the reveal that would remove
     * the clip never fires. Observe the section instead and reveal the
     * panel when the section enters the viewport.
     */
    document.querySelectorAll('main [data-block-uuid]').forEach((section) => {
        const clip = section.querySelector('.cta-era__clip');

        if (clip === null) {
            return;
        }

        const clipObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }

                    clipObserver.disconnect();
                    clip.classList.add('is-visible');
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -8% 0px' },
        );

        clipObserver.observe(section);
    });

    // The premium motion utilities share the same observer: masked
    // headline words, clip-revealing images and the timeline draw all
    // reveal once, when they enter the viewport.
    document.querySelectorAll('main [data-word-reveal], main [data-clip-reveal], main [data-timeline]').forEach((element) => {
        revealObserver.observe(element);
    });
}

/*
 * "On this page" rail (long content pages: legal policy text): mark the
 * section the reader is in, so the rail doubles as a position marker. The
 * last heading above the reading line wins; the mapping is built from the
 * hrefs the server rendered, so the rail never invents an anchor.
 */
const pageOutline = document.querySelector('[data-page-outline]');

if (pageOutline) {
    const outlineLinks = new Map(
        Array.from(pageOutline.querySelectorAll('a[href^="#"]')).map((link) => [
            decodeURIComponent(link.getAttribute('href').slice(1)),
            link,
        ]),
    );

    const outlineHeadings = Array.from(document.querySelectorAll('.page__content h2')).filter(
        (heading) => heading.id !== '' && outlineLinks.has(heading.id),
    );

    if (outlineHeadings.length > 0) {
        const readingLine = 200;
        let activeOutlineId = null;
        let outlineTicking = false;

        const refreshOutline = () => {
            outlineTicking = false;

            let current = outlineHeadings[0];

            for (const heading of outlineHeadings) {
                if (heading.getBoundingClientRect().top - readingLine > 0) {
                    break;
                }

                current = heading;
            }

            if (current.id === activeOutlineId) {
                return;
            }

            activeOutlineId = current.id;

            outlineLinks.forEach((link, id) => {
                if (id === activeOutlineId) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        window.addEventListener(
            'scroll',
            () => {
                if (!outlineTicking) {
                    outlineTicking = true;
                    requestAnimationFrame(refreshOutline);
                }
            },
            { passive: true },
        );

        refreshOutline();
    }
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
 * Landowners FAQ: smooth open. The closing direction already animates
 * through the CSS grid-rows transition, but opening cannot — the
 * browser does not render closed <details> content, so there is no
 * starting frame to transition from. This handler renders the answer
 * at 0 rows, forces a reflow, then lets the stylesheet take it to 1
 * row in the next frame so the transition animates. Without JS the
 * native <details> toggle still works (it just snaps open). Reduced
 * motion is left to the native toggle: the CSS disables the
 * transition there, so the answer appears instantly.
 */
document.querySelectorAll('.landowners-era__faq-item').forEach((item) => {
    const summary = item.querySelector('summary');
    const answer = item.querySelector('.landowners-era__faq-answer');

    if (!summary || !answer) {
        return;
    }

    summary.addEventListener('click', (event) => {
        if (prefersReducedMotion) {
            return;
        }

        event.preventDefault();

        if (item.open) {
            item.removeAttribute('open');
            return;
        }

        item.setAttribute('open', '');
        answer.style.gridTemplateRows = '0fr';
        // Force a reflow so the 0-row state is painted before the
        // switch to 1 row below animates from it.
        void answer.offsetHeight;
        requestAnimationFrame(() => {
            answer.style.gridTemplateRows = '';
        });
    });
});

/*
 * Careers FAQ: smooth open, mirroring the Landowners FAQ handler
 * above. Same grid-rows mechanism and the same reflow trick: the
 * closing direction animates through CSS alone, but opening needs
 * the answer rendered at 0 rows first so there is a starting frame
 * to transition from. Without JS the native <details> toggle still
 * works (it just snaps open). Reduced motion is left to the native
 * toggle: the CSS disables the transition there, so the answer
 * appears instantly.
 */
document.querySelectorAll('.careers-era__faq-item').forEach((item) => {
    const summary = item.querySelector('summary');
    const answer = item.querySelector('.careers-era__faq-answer-wrap');

    if (!summary || !answer) {
        return;
    }

    summary.addEventListener('click', (event) => {
        if (prefersReducedMotion) {
            return;
        }

        event.preventDefault();

        if (item.open) {
            item.removeAttribute('open');
            return;
        }

        item.setAttribute('open', '');
        answer.style.gridTemplateRows = '0fr';
        // Force a reflow so the 0-row state is painted before the
        // switch to 1 row below animates from it.
        void answer.offsetHeight;
        requestAnimationFrame(() => {
            answer.style.gridTemplateRows = '';
        });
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

/*
 * Project gallery feature tile: decode-gated ken-burns. The large
 * tile only starts its slow zoom once its image has decoded (2.5s
 * backstop, same as the hero), so the motion never plays over an
 * empty frame. The CSS also requires #gallery.is-visible, so the
 * zoom only starts when the section scrolls into view; the media
 * query keeps it desktop-only and off under reduced motion.
 */
if (!prefersReducedMotion) {
    const galleryFeatureImage = document.querySelector('.project-detail__gallery-feature img');

    if (galleryFeatureImage) {
        let featureReady = false;

        const markFeatureReady = () => {
            if (!featureReady) {
                featureReady = true;
                galleryFeatureImage.closest('figure')?.classList.add('is-decoded');
            }
        };

        if (galleryFeatureImage.complete && galleryFeatureImage.naturalWidth > 0) {
            markFeatureReady();
        } else {
            galleryFeatureImage.addEventListener('load', markFeatureReady, { once: true });
            galleryFeatureImage.addEventListener('error', markFeatureReady, { once: true });

            if (typeof galleryFeatureImage.decode === 'function') {
                galleryFeatureImage.decode().then(markFeatureReady).catch(() => {});
            }

            window.setTimeout(markFeatureReady, 2500);
        }
    }
}

/*
 * Header theme (ERA, Phase 1): sections declare their theme with
 * data-header-theme="dark"|"light" (the hero is dark). The themed
 * section currently spanning the 70px line owns the header: dark at
 * the very top → transparent with light text (data-solid false);
 * dark once scrolled → dark solid (data-solid true, data-theme dark,
 * styled in navigation.css), so the hero's own intro never shows
 * through over the nav links; light → solid ivory with dark text
 * (data-solid true). data-theme mirrors the decision for later
 * phases. No themed section under the header means light (solid) —
 * so the header is always readable. Pages with no themed sections at
 * all keep the scroll fallback in refreshHeaderSolid. Reduced motion
 * keeps the same logic: the flip is a colour change, not motion.
 */
const refreshHeaderTheme = () => {
    if (!header || !isOverlayHeader) {
        return;
    }

    const themed = document.querySelectorAll('[data-header-theme]');

    if (themed.length === 0) {
        return;
    }

    let theme = 'light';

    themed.forEach((section) => {
        const rect = section.getBoundingClientRect();

        if (rect.top <= 70 && rect.bottom >= 70) {
            theme = section.dataset.headerTheme || theme;
        }
    });

    header.dataset.theme = theme;
    header.dataset.solid = String(theme === 'light' || window.scrollY > 32);
};

window.addEventListener('scroll', refreshHeaderTheme, { passive: true });
window.addEventListener('resize', refreshHeaderTheme);
refreshHeaderTheme();

/*
 * Pinned progress (ERA, Phase 1): elements with [data-pinned-progress]
 * get --p (0..1) as a tall section travels through the viewport —
 * 0 when its top reaches the viewport, 1 when its bottom does. CSS
 * consumes --p (motion.css .era-pin-*). One rAF-throttled scroll
 * listener for all of them. Skipped under reduced motion: the CSS
 * falls back to --p: 0, fully visible.
 */
if (!prefersReducedMotion) {
    const pinnedElements = Array.from(document.querySelectorAll('[data-pinned-progress]'));

    if (pinnedElements.length > 0) {
        let pinnedTicking = false;

        const updatePinnedProgress = () => {
            pinnedTicking = false;

            pinnedElements.forEach((element) => {
                const rect = element.getBoundingClientRect();
                const total = rect.height - window.innerHeight;
                const progress = total > 0
                    ? Math.min(1, Math.max(0, -rect.top / total))
                    : 0;

                element.style.setProperty('--p', progress.toFixed(4));
            });
        };

        const schedulePinnedProgress = () => {
            if (!pinnedTicking) {
                pinnedTicking = true;
                requestAnimationFrame(updatePinnedProgress);
            }
        };

        window.addEventListener('scroll', schedulePinnedProgress, { passive: true });
        window.addEventListener('resize', schedulePinnedProgress);
        updatePinnedProgress();
    }
}

/*
 * Project hero Scroll Expand: the cover in [data-hero-expand] opens
 * from its framed window to full-bleed as its track travels through
 * the viewport. Progress is lerped toward the scroll target so the
 * expansion eases instead of tracking the scroll 1:1; the loop stops
 * once settled, so it costs nothing at rest. The first update snaps
 * to the target (a refresh mid-page must not replay the opening).
 * Skipped under reduced motion: the CSS rests the frame fully open.
 */
if (!prefersReducedMotion) {
    const expandTracks = Array.from(document.querySelectorAll('[data-hero-expand]'));

    if (expandTracks.length > 0) {
        const expandState = new Map();
        let expandRaf = 0;

        const updateHeroExpand = () => {
            expandRaf = 0;

            let stillSettling = false;

            expandTracks.forEach((track) => {
                const state = expandState.get(track);
                const rect = track.getBoundingClientRect();
                const total = rect.height - window.innerHeight;
                const target = total > 0
                    ? Math.min(1, Math.max(0, -rect.top / total))
                    : 1;

                if (!state.initialized) {
                    state.current = target;
                    state.initialized = true;
                } else {
                    state.current += (target - state.current) * 0.1;

                    if (Math.abs(target - state.current) > 0.0005) {
                        stillSettling = true;
                    } else {
                        state.current = target;
                    }
                }

                track.style.setProperty('--p', state.current.toFixed(4));
                track.classList.toggle('project-hero-expand--caption-on', state.current >= 0.78);
            });

            if (stillSettling) {
                expandRaf = requestAnimationFrame(updateHeroExpand);
            }
        };

        const scheduleHeroExpand = () => {
            if (!expandRaf) {
                expandRaf = requestAnimationFrame(updateHeroExpand);
            }
        };

        expandTracks.forEach((track) => {
            expandState.set(track, { current: 0, initialized: false });
        });

        window.addEventListener('scroll', scheduleHeroExpand, { passive: true });
        window.addEventListener('resize', scheduleHeroExpand);
        updateHeroExpand();
    }
}

/*
 * Intro dome title (ERA, 2026-12-05): draw the eyebrow's arc from the
 * section's own dome. The arc's vertical depth is the dome's ry (read
 * back from computed style, so CSS stays the single source of truth),
 * offset down by 1.0em so the glyphs sit inside the cream instead of
 * poking above the dome edge (Instrument Serif's tall ascender needs
 * the full em). The arc is TIGHTER than the dome edge
 * (rx 0.30 × width, not 0.50 ×): the dome is a wide shallow ellipse,
 * so a short centred title on its exact edge reads nearly flat — the
 * tighter arc is what makes the curve visible, ERA-style. The arc
 * spans exactly 2 × rx, so the radii never need SVG's auto-scaling
 * (which silently re-shaped the arc when rx was read as 35px from a
 * computed "35.23%" — see the % handling below). As --arch → 0 the
 * arc flattens and CSS fades the title out (opacity: var(--arch)) —
 * the title never straightens, it hands over to the plain eyebrow.
 * The SVG height tracks the arc so the text is never clipped. Runs
 * even when the title is hidden (mobile, display:none); the update is
 * cheap, so there is no special-casing beyond the width guard.
 */
const DOME_TITLE_RX_FACTOR = 0.30;

const updateDomeTitle = (section, svg) => {
    const rect = section.getBoundingClientRect();
    const width = rect.width;

    if (width <= 0) {
        return;
    }

    const path = svg.querySelector('path');
    const text = svg.querySelector('text');

    if (path === null || text === null) {
        return;
    }

    /*
     * Computed border-radius keeps the horizontal radius as a
     * percentage (35.23% at --arch 0.7046) — parseFloat alone would
     * read it as 35px and flatten the arc. Resolve % against the
     * section's own width (horizontal) / height (vertical).
     */
    const toPx = (value, reference) => value.trim().endsWith('%')
        ? (parseFloat(value) / 100) * reference
        : parseFloat(value) || 0;
    const radii = window.getComputedStyle(section).borderTopLeftRadius.split(' ');
    const ry = toPx(radii[1] ?? radii[0] ?? '', rect.height);
    const fontSize = parseFloat(window.getComputedStyle(text).fontSize) || 0;
    const offset = fontSize * 1.0;

    const textRx = width * DOME_TITLE_RX_FACTOR;
    const x0 = (width - textRx * 2) / 2;
    const x1 = x0 + textRx * 2;

    path.setAttribute('d', `M ${x0} ${ry + offset} A ${textRx} ${ry} 0 0 1 ${x1} ${ry + offset}`);
    svg.style.height = `${ry + offset}px`;
};

/*
 * Arch wipe (ERA, homepage): elements with [data-arch] get --arch
 * (1..0) — 1 = full dome as the section enters, 0 = flat once it
 * arrives. Two drivers. Pinned sections (Reasons, Location,
 * Amenities, Intro — they also carry [data-pinned-progress]) keep the
 * full dome while they rise, then flatten over the first 30% of the
 * pin — the clone's Benefits curve (archR = (1 - p / 0.3) * 50rem),
 * so the dome lingers while the section is stuck at the top. Plain
 * sections flatten as their top travels from the viewport bottom to
 * the top. The pin driver applies ONLY when the pin layout is
 * actually engaged — the blade's script adds a `--js` class on
 * desktop with motion allowed. On mobile, tablet, or reduced motion
 * the pin is off, so a pinned section must use the entry driver
 * instead: otherwise the dome stays frozen full through the whole
 * entry and flattens in one abrupt burst after the top passes the
 * viewport (seen on mobile 2026-12-05 — the intro dome looked
 * stuck). CSS consumes --arch (motion.css .page--home [data-arch]).
 * One rAF-throttled scroll listener. Skipped under reduced motion:
 * --arch stays 0 (flat), sections fully visible. Without JS the var
 * defaults to 0, so sections render flat.
 */
if (!prefersReducedMotion) {
    const archElements = Array.from(document.querySelectorAll('.page--home [data-arch]'));

    if (archElements.length > 0) {
        let archTicking = false;

        const updateArch = () => {
            archTicking = false;

            const viewportHeight = window.innerHeight;

            archElements.forEach((element) => {
                const rect = element.getBoundingClientRect();
                let arch;

                // Pin driver only when the pin layout is engaged (a
                // `--js` class the section's own script adds on
                // desktop with motion allowed). Without it — mobile,
                // tablet, reduced motion — the section is a plain
                // scrolling section and must use the entry driver.
                const pinEngaged = element.hasAttribute('data-pinned-progress')
                    && Array.from(element.classList).some((c) => c.endsWith('--js'));

                if (pinEngaged) {
                    const total = rect.height - viewportHeight;
                    const p = total > 0
                        ? Math.min(1, Math.max(0, -rect.top / total))
                        : 0;

                    arch = 1 - Math.min(1, p / 0.3);
                } else {
                    const progress = Math.min(1, Math.max(0,
                        (viewportHeight - rect.top) / (viewportHeight * 0.85)));

                    arch = 1 - progress;
                }

                element.style.setProperty('--arch', arch.toFixed(4));

                const domeTitle = element.querySelector('[data-dome-title]');

                if (domeTitle !== null) {
                    updateDomeTitle(element, domeTitle);
                }
            });
        };

        const scheduleArch = () => {
            if (!archTicking) {
                archTicking = true;
                requestAnimationFrame(updateArch);
            }
        };

        window.addEventListener('scroll', scheduleArch, { passive: true });
        window.addEventListener('resize', scheduleArch);
        updateArch();
    }
}

/*
 * Journey line (About, ERA): [data-journey] lists get --journey-p
 * (0..1) as they travel through the viewport — 0 when the list's top
 * reaches the viewport bottom, 1 when its bottom leaves the viewport
 * top. The CSS fill grows with it. One rAF-throttled scroll listener.
 * Skipped under reduced motion: the CSS falls back to a fully drawn
 * line. Without JS the var defaults to 1, so the line is drawn.
 */
if (!prefersReducedMotion) {
    const journeyLists = Array.from(document.querySelectorAll('[data-journey]'));

    if (journeyLists.length > 0) {
        let journeyTicking = false;

        const updateJourney = () => {
            journeyTicking = false;

            journeyLists.forEach((list) => {
                const rect = list.getBoundingClientRect();
                const progress = Math.min(1, Math.max(0,
                    (window.innerHeight - rect.top) / (window.innerHeight + rect.height)));

                list.style.setProperty('--journey-p', progress.toFixed(4));
            });
        };

        const scheduleJourney = () => {
            if (!journeyTicking) {
                journeyTicking = true;
                requestAnimationFrame(updateJourney);
            }
        };

        window.addEventListener('scroll', scheduleJourney, { passive: true });
        window.addEventListener('resize', scheduleJourney);
        updateJourney();
    }
}

/*
 * Magnetic hover (ERA, Phase 1): [data-magnetic] elements drift toward
 * the cursor (strength 0.32) and spring back on leave. Fine pointers
 * only; reduced motion skips it entirely (motion.css falls back to no
 * transform).
 */
if (!prefersReducedMotion && window.matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('[data-magnetic]').forEach((element) => {
        element.addEventListener('mousemove', (event) => {
            const rect = element.getBoundingClientRect();
            const x = (event.clientX - (rect.left + rect.width / 2)) * 0.32;
            const y = (event.clientY - (rect.top + rect.height / 2)) * 0.32;

            element.style.setProperty('--mx', `${x.toFixed(1)}px`);
            element.style.setProperty('--my', `${y.toFixed(1)}px`);
        });

        element.addEventListener('mouseleave', () => {
            element.style.setProperty('--mx', '0px');
            element.style.setProperty('--my', '0px');
        });
    });
}

/*
 * Scroll rail (ERA, Phase 1): the fixed left rail shows scroll progress
 * 00→100 with a fill track. While the footer is in view the rail hides
 * (navigation.css .is-at-footer) so it never overlaps the footer logo;
 * the footer carries its own Back to top button. Clicking the rail
 * scrolls to the top through Lenis, or instantly under reduced motion
 * / without Lenis.
 */
const rail = document.querySelector('[data-scroll-rail]');

if (rail) {
    const railCount = rail.querySelector('[data-scroll-rail-count]');
    const railFill = rail.querySelector('[data-scroll-rail-fill]');
    const railLabel = rail.querySelector('[data-scroll-rail-label]');

    const updateRail = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
        const value = Math.round(progress * 100);

        if (railCount) {
            railCount.textContent = String(value).padStart(2, '0');
        }

        if (railFill) {
            railFill.style.height = `${(progress * 100).toFixed(1)}%`;
        }
    };

    let railTicking = false;

    const scheduleRail = () => {
        if (!railTicking) {
            railTicking = true;
            requestAnimationFrame(() => {
                railTicking = false;
                updateRail();
            });
        }
    };

    window.addEventListener('scroll', scheduleRail, { passive: true });
    window.addEventListener('resize', scheduleRail);
    updateRail();

    const footer = document.querySelector('footer');

    if (footer && 'IntersectionObserver' in window) {
        const footerObserver = new IntersectionObserver(
            (entries) => {
                const nearFooter = entries.some((entry) => entry.isIntersecting);

                rail.classList.toggle('is-at-footer', nearFooter);

                if (railLabel) {
                    railLabel.textContent = nearFooter ? 'To top' : 'Scroll';
                }
            },
            { rootMargin: '0px 0px -10% 0px' },
        );

        footerObserver.observe(footer);
    }

    rail.addEventListener('click', () => {
        if (lenis !== null) {
            lenis.scrollTo(0, { duration: 1.4 });
        } else {
            window.scrollTo({ top: 0 });
        }
    });
}

/*
 * Footer Back to top button: same scroll behaviour as the rail —
 * through Lenis when it is running, instant otherwise (reduced motion
 * never gets Lenis, so it never gets an animated scroll either).
 */
const footerToTop = document.querySelector('[data-footer-to-top]');

if (footerToTop) {
    footerToTop.addEventListener('click', () => {
        if (lenis !== null) {
            lenis.scrollTo(0, { duration: 1.4 });
        } else {
            window.scrollTo({ top: 0 });
        }
    });
}

/*
 * ERA hero (Phase 2): day/night tabs, hotspot pins and decode gating.
 *
 * Day/night: the BY DAY / BY NIGHT links in the sub-headline toggle
 * .is-night on the hero background (dusk filter + tint + glow, or a
 * real dusk photograph crossfade when one exists). Links, not a switch
 * — exactly like the live ERA site.
 *
 * Hotspots: click (or tap) toggles a card; on hover-capable pointers
 * hovering a pin opens its card too. One card open at a time; Escape,
 * the card's close button, or clicking another pin closes. Without JS
 * the pins are inert links to nothing and the cards stay hidden.
 *
 * Decode gating: the day photograph fades in only after decode (2.5s
 * backstop, same as the Direction B hero), so the zoom never plays
 * over an empty frame.
 */
document.querySelectorAll('[data-hero-era]').forEach((hero) => {
    const bg = hero.querySelector('[data-hero-era-bg]');

    if (bg) {
        const images = Array.from(bg.querySelectorAll('[data-hero-era-img]'));

        const markDecoded = () => bg.classList.add('is-decoded');

        let decodedCount = 0;

        images.forEach((img) => {
            const done = () => {
                decodedCount += 1;

                if (decodedCount === 1) {
                    markDecoded();
                }
            };

            if (img.complete && img.naturalWidth > 0) {
                done();
            } else if (typeof img.decode === 'function') {
                img.decode().then(done).catch(done);
            } else {
                img.addEventListener('load', done, { once: true });
                img.addEventListener('error', done, { once: true });
            }
        });

        if (images.length === 0) {
            markDecoded();
        }

        setTimeout(markDecoded, 2500);
    }

    const tabs = Array.from(hero.querySelectorAll('[data-hero-daynight]'));

    const setNight = (night) => {
        if (bg) {
            bg.classList.toggle('is-night', night);
        }

        tabs.forEach((tab) => {
            const isNightTab = tab.dataset.heroDaynight === 'night';
            const active = night === isNightTab;

            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', (event) => {
            event.preventDefault();
            setNight(tab.dataset.heroDaynight === 'night');
        });
    });

    const pins = Array.from(hero.querySelectorAll('[data-hero-pin]'));
    const tips = Array.from(hero.querySelectorAll('[data-hero-tip]'));
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const pinned = new Set();

    const closeTip = (id) => {
        const tip = tips.find((candidate) => candidate.dataset.heroTip === id);
        const pin = pins.find((candidate) => candidate.dataset.heroPin === id);

        if (tip) {
            tip.classList.remove('is-open');
        }

        if (pin) {
            pin.classList.remove('is-active');
            pin.setAttribute('aria-expanded', 'false');
        }

        pinned.delete(id);
    };

    const closeTips = () => {
        tips.forEach((tip) => closeTip(tip.dataset.heroTip));
    };

    const openTip = (id, isPinned) => {
        const tip = tips.find((candidate) => candidate.dataset.heroTip === id);
        const pin = pins.find((candidate) => candidate.dataset.heroPin === id);

        if (! tip || ! pin) {
            return;
        }

        const wasOpen = tip.classList.contains('is-open');
        const wasPinned = pinned.has(id);

        closeTips();

        // Clicking an already pinned-open pin toggles it closed; every
        // other path re-opens it (a click on a hover-opened card pins
        // it open instead of closing it under the cursor).
        if (wasOpen && wasPinned && isPinned) {
            return;
        }

        tip.classList.add('is-open');
        pin.classList.add('is-active');
        pin.setAttribute('aria-expanded', 'true');

        if (isPinned) {
            pinned.add(id);
        }
    };

    pins.forEach((pin) => {
        const id = pin.dataset.heroPin;

        pin.addEventListener('click', () => openTip(id, true));

        if (canHover) {
            pin.addEventListener('mouseenter', () => {
                if (pinned.size === 0) {
                    openTip(id, false);
                }
            });

            pin.addEventListener('mouseleave', () => {
                if (pinned.has(id)) {
                    return;
                }

                setTimeout(() => {
                    const tip = tips.find((candidate) => candidate.dataset.heroTip === id);

                    if (tip && ! tip.matches(':hover') && ! pinned.has(id)) {
                        closeTip(id);
                    }
                }, 120);
            });
        }
    });

    tips.forEach((tip) => {
        const id = tip.dataset.heroTip;

        tip.querySelector('[data-hero-tip-close]')?.addEventListener('click', closeTips);

        if (canHover) {
            tip.addEventListener('mouseleave', () => {
                if (! pinned.has(id)) {
                    closeTip(id);
                }
            });
        }
    });

    hero.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeTips();
        }
    });
});

/*
 * Buyers page (ERA roadmap): project explorer filter, payment
 * calculator and site-visit day/slot picker. All client-side; the
 * calculator is input-driven because the CMS holds no prices — the
 * visitor enters the price per sq ft the sales team quoted them, and
 * the maths is the prototype's (total, down, monthly instalment,
 * standard amortisation EMI) with the invented parking tiers left
 * out. No-JS fallback: the calculator shows dashes with its hint,
 * and the visit form still submits (day/slot are nullable server-side).
 */
const buyersExplorer = document.querySelector('[data-buyers-grid]');

if (buyersExplorer) {
    const filterButtons = document.querySelectorAll('[data-buyers-filter]');
    const cards = buyersExplorer.querySelectorAll('[data-buyers-card]');
    const empty = document.querySelector('[data-buyers-empty]');
    const emptyName = document.querySelector('[data-buyers-empty-name]');

    const paintFilter = (button) => {
        filterButtons.forEach((candidate) => {
            const active = candidate === button;
            candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
            candidate.classList.toggle('border-ink', active);
            candidate.classList.toggle('bg-ink', active);
            candidate.classList.toggle('text-surface', active);
            candidate.classList.toggle('border-line', !active);
            candidate.classList.toggle('bg-surface', !active);
            candidate.classList.toggle('text-ink', !active);
        });
    };

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const slug = button.dataset.buyersFilter;
            let visible = 0;

            cards.forEach((card) => {
                const show = slug === 'all' || card.dataset.category === slug;
                card.style.display = show ? '' : 'none';
                if (show) {
                    visible += 1;
                }
            });

            if (empty) {
                empty.classList.toggle('hidden', visible > 0);
            }

            if (emptyName) {
                emptyName.textContent = slug === 'all'
                    ? 'projects'
                    : (button.dataset.buyersFilterName ?? 'projects');
            }

            paintFilter(button);
        });
    });
}

const buyersCalculator = document.querySelector('[data-buyers-calculator]');

if (buyersCalculator) {
    const money = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 0 });
    const taka = (value) => `৳${money.format(Math.round(value))}`;

    const sizeInput = buyersCalculator.querySelector('[data-buyers-calc-size]');
    const sizeValue = buyersCalculator.querySelector('[data-buyers-calc-size-value]');
    const priceInput = buyersCalculator.querySelector('[data-buyers-calc-price]');
    const downInput = buyersCalculator.querySelector('[data-buyers-calc-down]');
    const downValue = buyersCalculator.querySelector('[data-buyers-calc-down-value]');
    const monthsInput = buyersCalculator.querySelector('[data-buyers-calc-months]');
    const monthsValue = buyersCalculator.querySelector('[data-buyers-calc-months-value]');
    const interestInput = buyersCalculator.querySelector('[data-buyers-calc-interest]');
    const interestValue = buyersCalculator.querySelector('[data-buyers-calc-interest-value]');
    const tenureInput = buyersCalculator.querySelector('[data-buyers-calc-tenure]');
    const tenureValue = buyersCalculator.querySelector('[data-buyers-calc-tenure-value]');
    const instalmentsBox = buyersCalculator.querySelector('[data-buyers-calc-instalments]');
    const loanBox = buyersCalculator.querySelector('[data-buyers-calc-loan]');
    const totalOut = buyersCalculator.querySelector('[data-buyers-calc-total]');
    const downOut = buyersCalculator.querySelector('[data-buyers-calc-down-amount]');
    const monthlyOut = buyersCalculator.querySelector('[data-buyers-calc-monthly]');
    const monthlyLabel = buyersCalculator.querySelector('[data-buyers-calc-monthly-label]');
    const hint = buyersCalculator.querySelector('[data-buyers-calc-hint]');
    const projectNote = buyersCalculator.querySelector('[data-buyers-calc-project-note]');
    const projectButtons = buyersCalculator.querySelectorAll('[data-buyers-calc-project]');
    const modeButtons = buyersCalculator.querySelectorAll('[data-buyers-calc-mode-btn]');

    let mode = 'instalments';

    const recalculate = () => {
        const size = Number(sizeInput?.value ?? 0);
        const price = Number(priceInput?.value ?? 0);
        const downPct = Number(downInput?.value ?? 20);

        if (sizeValue) {
            sizeValue.textContent = `${money.format(size)} sq ft`;
        }

        if (downValue) {
            downValue.textContent = `${downPct}%`;
        }

        if (monthsValue && monthsInput) {
            monthsValue.textContent = `${monthsInput.value} months`;
        }

        if (interestValue && interestInput) {
            interestValue.textContent = `${Number(interestInput.value).toString()}%`;
        }

        if (tenureValue && tenureInput) {
            tenureValue.textContent = `${tenureInput.value} years`;
        }

        if (!price || price <= 0) {
            totalOut.textContent = '—';
            downOut.textContent = '—';
            monthlyOut.textContent = '—';

            if (hint) {
                hint.textContent = 'Enter the price per square foot the sales team quoted you, and the figures appear here.';
            }

            return;
        }

        const total = size * price;
        const down = (total * downPct) / 100;
        const balance = total - down;

        totalOut.textContent = taka(total);
        downOut.textContent = taka(down);

        if (mode === 'loan') {
            const annual = Number(interestInput?.value ?? 11);
            const years = Number(tenureInput?.value ?? 20);
            const r = annual / 100 / 12;
            const n = years * 12;
            const emi = (balance * r * ((1 + r) ** n)) / (((1 + r) ** n) - 1);

            monthlyOut.textContent = taka(emi);

            if (monthlyLabel) {
                monthlyLabel.textContent = 'Monthly EMI';
            }

            if (hint) {
                hint.textContent = `On a home loan of ${taka(balance)} at ${annual}% over ${years} years.`;
            }
        } else {
            const months = Number(monthsInput?.value ?? 24);

            monthlyOut.textContent = taka(balance / months);

            if (monthlyLabel) {
                monthlyLabel.textContent = 'Monthly instalment';
            }

            if (hint) {
                hint.textContent = `The balance of ${taka(balance)} spread over ${months} months.`;
            }
        }
    };

    modeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            mode = button.dataset.buyersCalcModeBtn;

            modeButtons.forEach((candidate) => {
                const active = candidate === button;
                candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
                candidate.classList.toggle('border-white', active);
                candidate.classList.toggle('bg-white', active);
                candidate.classList.toggle('text-ink', active);
                candidate.classList.toggle('border-white/30', !active);
                candidate.classList.toggle('bg-transparent', !active);
                candidate.classList.toggle('text-on-dark', !active);
            });

            if (instalmentsBox) {
                instalmentsBox.hidden = mode !== 'instalments';
            }

            if (loanBox) {
                loanBox.hidden = mode !== 'loan';
            }

            recalculate();
        });
    });

    projectButtons.forEach((button) => {
        button.addEventListener('click', () => {
            projectButtons.forEach((candidate) => {
                const active = candidate === button;
                candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
                candidate.classList.toggle('border-white', active);
                candidate.classList.toggle('bg-white', active);
                candidate.classList.toggle('text-ink', active);
                candidate.classList.toggle('border-white/30', !active);
                candidate.classList.toggle('bg-transparent', !active);
                candidate.classList.toggle('text-on-dark', !active);
            });

            if (projectNote) {
                projectNote.textContent = `${button.dataset.buyersCalcProject} — price on request. Enter the price per sq ft the sales team quoted you.`;
            }
        });
    });

    [sizeInput, priceInput, downInput, monthsInput, interestInput, tenureInput].forEach((input) => {
        input?.addEventListener('input', recalculate);
    });

    recalculate();
}

/*
 * Site-visit picker: the next 14 days from tomorrow, in Asia/Dhaka.
 * Slots are 10:00 / 11:30 / 13:00 / 15:00 / 16:30; on Fridays only
 * 15:00 and 16:30 (after Jumu'ah). The chosen day and slot land in
 * the hidden visit_date / visit_slot fields. The form blocks submit
 * until both are picked; the server treats them as nullable, so a
 * no-JS submit still lands in the inbox.
 */
const visitForm = document.querySelector('[data-buyers-visit-form]');

if (visitForm) {
    const daysBox = visitForm.querySelector('[data-visit-days]');
    const slotsBox = visitForm.querySelector('[data-visit-slots]');
    const dateInput = visitForm.querySelector('[data-visit-date]');
    const slotInput = visitForm.querySelector('[data-visit-slot]');
    const dayError = visitForm.querySelector('[data-visit-day-error]');
    const slotError = visitForm.querySelector('[data-visit-slot-error]');
    const slotNote = visitForm.querySelector('[data-visit-slot-note]');

    const ALL_SLOTS = ['10:00', '11:30', '13:00', '15:00', '16:30'];
    const FRIDAY_SLOTS = ['15:00', '16:30'];

    const dhakaParts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Dhaka',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });

    const dhakaToday = () => {
        const parts = dhakaParts.formatToParts(new Date());
        const get = (type) => Number(parts.find((part) => part.type === type)?.value ?? 0);

        return new Date(Date.UTC(get('year'), get('month') - 1, get('day'), 12));
    };

    const dayLabel = (date) => new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Dhaka',
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    }).format(date);

    const isoDate = (date) => date.toISOString().slice(0, 10);

    const makePick = (label, value) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'buyers-era__pick';
        button.textContent = label;
        button.setAttribute('aria-pressed', 'false');
        button.dataset.value = value;

        return button;
    };

    const paintPicks = (box, value) => {
        box?.querySelectorAll('.buyers-era__pick').forEach((button) => {
            button.setAttribute('aria-pressed', button.dataset.value === value ? 'true' : 'false');
        });
    };

    let selectedDate = dateInput?.value ?? '';
    let selectedSlot = slotInput?.value ?? '';

    const renderSlots = () => {
        if (!slotsBox) {
            return;
        }

        slotsBox.querySelectorAll('.buyers-era__pick').forEach((button) => button.remove());

        if (!selectedDate) {
            if (slotNote) {
                slotNote.textContent = 'Pick a day first — the available times appear here.';
            }

            return;
        }

        const day = new Date(`${selectedDate}T12:00:00Z`);
        const isFriday = day.getUTCDay() === 5;
        const slots = isFriday ? FRIDAY_SLOTS : ALL_SLOTS;

        if (slotNote) {
            slotNote.textContent = isFriday
                ? 'Friday: after Jumu\'ah only — 15:00 and 16:30.'
                : 'Visits run 10:00–16:30.';
        }

        slots.forEach((slot) => {
            const button = makePick(slot, slot);

            button.addEventListener('click', () => {
                selectedSlot = slot;
                if (slotInput) {
                    slotInput.value = slot;
                }

                paintPicks(slotsBox, slot);
                slotError?.classList.add('hidden');
            });

            slotsBox.appendChild(button);
        });

        if (selectedSlot && !slots.includes(selectedSlot)) {
            selectedSlot = '';
            if (slotInput) {
                slotInput.value = '';
            }
        }

        paintPicks(slotsBox, selectedSlot);
    };

    if (daysBox) {
        const start = dhakaToday();
        start.setUTCDate(start.getUTCDate() + 1);

        for (let i = 0; i < 14; i += 1) {
            const date = new Date(start);
            date.setUTCDate(start.getUTCDate() + i);

            const button = makePick(dayLabel(date), isoDate(date));

            button.addEventListener('click', () => {
                selectedDate = isoDate(date);
                if (dateInput) {
                    dateInput.value = selectedDate;
                }

                paintPicks(daysBox, selectedDate);
                dayError?.classList.add('hidden');
                renderSlots();
            });

            daysBox.appendChild(button);
        }

        paintPicks(daysBox, selectedDate);
        renderSlots();
    }

    visitForm.addEventListener('submit', (event) => {
        let blocked = false;

        if (!selectedDate) {
            dayError?.classList.remove('hidden');
            blocked = true;
        }

        if (!selectedSlot) {
            slotError?.classList.remove('hidden');
            blocked = true;
        }

        if (blocked) {
            event.preventDefault();
        }
    });
}

