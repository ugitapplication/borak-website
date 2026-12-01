@props(['overlay' => false])

@php
    use App\Models\NavigationItem;
    use App\Support\Navigation\NavigationMenu;

    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $darkLogo = $settings->logoUrl() ?? asset('images/borak-logo.svg');
    $lightLogo = $settings->logoLightUrl() ?? asset('images/borak-logo-light.svg');
    $navigation = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_HEADER);
    $hasNavigation = $navigation->isNotEmpty();

    $phone = $settings->primaryPhone();
    $email = $settings->primaryEmail();
@endphp

<header
    class="site-header {{ $overlay ? 'site-header--overlay' : 'site-header--sticky' }}"
    data-site-header
    data-solid="{{ $overlay ? 'false' : 'true' }}"
>
    <div class="site-header__bar mx-auto flex max-w-[1440px] items-center justify-between gap-6 px-5 md:px-10 xl:px-14">
        <a href="{{ url('/') }}" class="site-header__brand" aria-label="{{ $siteName }} — home">
            <img src="{{ $darkLogo }}" alt="{{ $siteName }}" class="site-header__logo site-header__logo--dark" width="146" height="97">
            <img src="{{ $lightLogo }}" alt="" aria-hidden="true" class="site-header__logo site-header__logo--light" width="146" height="97">
        </a>

        @if ($hasNavigation)
            <nav aria-label="Primary" class="hidden flex-1 items-center justify-center gap-7 xl:flex" data-primary-nav>
                <ul class="flex items-center gap-7">
                    @foreach ($navigation as $item)
                        @php
                            $hasChildren = $item->children->isNotEmpty();
                            $key = (string) $item->getKey();
                        @endphp

                        <li @if ($hasChildren) data-mega-item="{{ $key }}" @endif>
                            <a
                                href="{{ $item->resolvedUrl() }}"
                                @if ($item->isCurrent()) aria-current="page" @endif
                                @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                @if ($hasChildren) aria-haspopup="true" aria-expanded="false" data-mega-trigger="{{ $key }}" @endif
                                class="header-nav__link link-line"
                            >
                                <span>{{ $item->label }}</span>

                                @if ($hasChildren)
                                    <svg class="header-nav__chevron" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                @endif

                                @if ($item->opensInNewTab())
                                    <span class="sr-only"> (opens in a new tab)</span>
                                @endif
                            </a>

                            @if ($hasChildren)
                                <div class="mega-panel" data-mega-panel="{{ $key }}" aria-hidden="true">
                                    <div class="grain" aria-hidden="true"></div>

                                    @php
                                        // The rail shows the section's own
                                        // description from its linked page —
                                        // CMS copy, never a hard-coded blurb.
                                        // Menus without a linked page simply
                                        // have no rail.
                                        $railDescription = $item->page?->seoDescription();

                                        // seoDescription() cuts at a fixed
                                        // length, which can split a word
                                        // ("our values, o..."). Drop the
                                        // partial word so the rail ends
                                        // cleanly on a whole word.
                                        if ($railDescription !== null && str_ends_with($railDescription, '...')) {
                                            $railDescription = (string) preg_replace('/\s*\S+\.\.\.$/', '…', $railDescription);
                                        }
                                    @endphp

                                    <div class="mega-panel__inner mx-auto max-w-[1440px] px-5 py-10 md:px-10 xl:px-14">
                                        <div class="mega-panel__head">
                                            <p class="mega-panel__eyebrow">{{ $item->label }}</p>
                                            <a href="{{ $item->resolvedUrl() }}" class="mega-panel__overview link-line">
                                                <span>{{ $item->label }} overview</span>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                    <path d="M7 17 17 7M8 7h9v9" />
                                                </svg>
                                            </a>
                                        </div>

                                        <div class="mega-panel__body {{ $railDescription ? '' : 'mega-panel__body--no-rail' }}">
                                            <x-site.navigation-tree :items="$item->children" variant="mega" />

                                            @if ($railDescription)
                                                <aside class="mega-panel__rail" style="--d: 300ms">
                                                    <p class="mega-panel__rail-eyebrow">Overview</p>
                                                    <p class="mega-panel__rail-title">{{ $item->label }}</p>
                                                    <p class="mega-panel__rail-text">{{ $railDescription }}</p>
                                                    <a href="{{ $item->resolvedUrl() }}" class="mega-panel__rail-link">
                                                        <span>Explore {{ $item->label }}</span>
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                            <path d="M7 17 17 7M8 7h9v9" />
                                                        </svg>
                                                    </a>
                                                </aside>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="flex shrink-0 items-center gap-1 sm:gap-3">
            <x-ui.button :href="route('contact')" variant="outline-light" size="sm" class="site-header__enquire hidden md:inline-flex">
                Enquire
            </x-ui.button>

            @if ($hasNavigation)
                <button
                    type="button"
                    class="site-header__menu-button"
                    aria-label="Open menu"
                    aria-expanded="false"
                    data-menu-open
                >
                    <span class="site-header__menu-label">Menu</span>
                    <span class="site-header__menu-icon" aria-hidden="true"><span></span></span>
                </button>
            @endif
        </div>
    </div>

    <x-site.menu-overlay :items="$navigation" :phone="$phone" :email="$email" />
</header>
