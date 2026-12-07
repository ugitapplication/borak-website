{{--
    ERA-style site header (Phase 1): rotating circular Borak logo left;
    PROJECTS / ABOUT / BOOK A CALL / MENU right. The full IA lives in
    the MENU overlay — the desktop inline mega menus are gone by design
    (plan §2), so Investors / Governance / Landowners / Buyers / Careers
    / Contact are one MENU tap away, grouped like the old mega menu.

    The two inline links resolve from the CMS header menu by system
    key first, never from hard-coded URLs or labels: an admin who renames
    the Projects or About Us menu item changes its label in this
    header with it, and the link itself keeps working. A root without a
    key falls back to its resolved URL path, so an admin-added link to
    /projects or /about-us works exactly as it did before keys existed.
    BOOK A CALL opens the book-a-call modal (Phase 5, real form → enquiries inbox); its href
    stays as the no-JS fallback to the contact page.
--}}
@props(['overlay' => false])

@php
    use App\Models\NavigationItem;
    use App\Support\Navigation\NavigationMenu;

    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $navigation = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_HEADER);
    $hasNavigation = $navigation->isNotEmpty();

    $projectsItem = $navigation->first(
        fn ($item): bool => $item->key === 'projects'
    ) ?? $navigation->first(
        fn ($item): bool => trim((string) parse_url($item->resolvedUrl(), PHP_URL_PATH), '/') === 'projects'
    );
    $aboutItem = $navigation->first(
        fn ($item): bool => $item->key === 'about-us'
    ) ?? $navigation->first(
        fn ($item): bool => trim((string) parse_url($item->resolvedUrl(), PHP_URL_PATH), '/') === 'about-us'
    );
    $hasPrimaryLinks = $projectsItem !== null || $aboutItem !== null;

    $phone = $settings->primaryPhone();
    $email = $settings->primaryEmail();
@endphp

<header
    class="site-header {{ $overlay ? 'site-header--overlay' : 'site-header--sticky' }}"
    data-site-header
    data-solid="{{ $overlay ? 'false' : 'true' }}"
    data-theme="light"
>
    <div class="site-header__bar mx-auto flex max-w-[1440px] items-center justify-between gap-6 px-5 md:px-10 xl:px-14">
        <a href="{{ url('/') }}" class="site-header__brand" aria-label="{{ $siteName }} — home">
            <x-site.circular-logo />
        </a>

        <div class="flex shrink-0 items-center gap-5 sm:gap-7">
            @if ($hasPrimaryLinks)
                <nav aria-label="Primary" class="site-header__primary hidden xl:block">
                    <ul class="flex items-center gap-7">
                        @if ($projectsItem !== null)
                            <li>
                                <a
                                    href="{{ $projectsItem->resolvedUrl() }}"
                                    @if ($projectsItem->isCurrent()) aria-current="page" @endif
                                    @if ($projectsItem->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                    class="header-nav__link"
                                >
                                    <span class="roll">
                                        <span class="roll__t">{{ $projectsItem->label }}</span>
                                        <span class="roll__t roll__t--2" aria-hidden="true">{{ $projectsItem->label }}</span>
                                    </span>

                                    @if ($projectsItem->opensInNewTab())
                                        <span class="sr-only"> (opens in a new tab)</span>
                                    @endif
                                </a>
                            </li>
                        @endif

                        @if ($aboutItem !== null)
                            <li>
                                <a
                                    href="{{ $aboutItem->resolvedUrl() }}"
                                    @if ($aboutItem->isCurrent()) aria-current="page" @endif
                                    @if ($aboutItem->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                    class="header-nav__link"
                                >
                                    <span class="roll">
                                        <span class="roll__t">{{ $aboutItem->label }}</span>
                                        <span class="roll__t roll__t--2" aria-hidden="true">{{ $aboutItem->label }}</span>
                                    </span>

                                    @if ($aboutItem->opensInNewTab())
                                        <span class="sr-only"> (opens in a new tab)</span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>
            @endif

            <a href="{{ route('contact') }}" class="site-header__book hidden sm:inline-flex" data-book-call-open data-magnetic>
                <span class="site-header__book-fill" aria-hidden="true"></span>
                <span class="site-header__book-label">
                    <span>Book a call</span>
                    <span aria-hidden="true">Book a call</span>
                </span>
            </a>

            @if ($hasNavigation)
                <button
                    type="button"
                    class="site-header__menu-button"
                    aria-label="Open menu"
                    aria-expanded="false"
                    data-menu-open
                    data-magnetic
                >
                    <span class="site-header__menu-label">Menu</span>
                    <span class="site-header__menu-icon" aria-hidden="true"><span></span></span>
                </button>
            @endif
        </div>
    </div>

    <x-site.menu-overlay :items="$navigation" :phone="$phone" :email="$email" />
</header>
