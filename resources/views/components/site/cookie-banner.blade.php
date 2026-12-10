{{--
    Cookie banner (ERA port, Phase 5).

    Plain cream card, visible text — never the reference template's
    opaque .decor overlay that painted over its own copy (template
    bug #2). Accept and Decline both dismiss it; the choice is kept in
    localStorage so the banner does not return on the next page. Hidden
    by default; the `hidden` attribute is only removed by JS when no
    choice is stored yet.
--}}
<div class="cookie-banner" data-cookie-banner role="region" aria-label="Cookie notice" hidden>
    <p class="cookie-banner__text">
        We use cookies to make this site work and to understand how it is used.
    </p>

    <div class="cookie-banner__actions">
        <a href="{{ route('legal.cookies') }}" class="cookie-banner__link">Cookie policy</a>
        <button type="button" class="projects-era__btn projects-era__btn--sm projects-era__btn--primary" data-cookie-accept>
            <span class="projects-era__btn-fill" aria-hidden="true"></span>
            <span class="projects-era__btn-label">
                <span>Accept</span>
                <span aria-hidden="true">Accept</span>
            </span>
        </button>
        <button type="button" class="projects-era__btn projects-era__btn--sm" data-cookie-decline>
            <span class="projects-era__btn-fill" aria-hidden="true"></span>
            <span class="projects-era__btn-label">
                <span>Decline</span>
                <span aria-hidden="true">Decline</span>
            </span>
        </button>
    </div>
</div>
