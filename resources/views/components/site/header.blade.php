@props(['overlay' => false])

@php
    use App\Models\NavigationItem;
    use App\Support\Navigation\NavigationMenu;

    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $logo = $settings->logoUrl();
    $navigation = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_HEADER);
    $hasNavigation = $navigation->isNotEmpty();

    $phone = $settings->primaryPhone();
    $email = $settings->primaryEmail();

    $hasUtilityLinks = collect(config('site.utility_navigation', []))
        ->contains(fn (mixed $entry): bool => is_array($entry)
            && filled($entry['route'] ?? null)
            && Route::has($entry['route']));
    $hasUtility = $hasUtilityLinks || filled($phone) || filled($email);
@endphp

{{--
    The utility strip only renders on inner pages: over a full-bleed hero
    the header is fixed and transparent, so the strip would cover the
    photo. Its links (Investor Relations, phone, email) also live in the
    main navigation, the menu overlay and the footer.
--}}
@if (! $overlay && $hasUtility)
    <div class="utility-bar">
        <div class="site-container utility-bar__inner">
            @if (filled($settings->tagline()))
                <p class="utility-bar__note">{{ $settings->tagline() }}</p>
            @endif

            <x-site.utility-navigation :phone="$phone" :email="$email" />
        </div>
    </div>
@endif

<header
    class="site-header {{ $overlay ? 'site-header--overlay' : 'site-header--sticky' }}"
    data-site-header
    data-solid="{{ $overlay ? 'false' : 'true' }}"
>
    <div class="mx-auto flex h-16 max-w-[1440px] items-center justify-between gap-6 px-5 md:h-20 md:px-10 xl:px-14">
        <a href="{{ url('/') }}" class="site-header__brand" aria-label="{{ $siteName }} — home">
            @if (filled($logo))
                <img src="{{ $logo }}" alt="{{ $siteName }}" class="site-header__logo">
            @else
                <span class="site-header__wordmark">
                    <svg viewBox="0 0 28 28" width="30" height="30" aria-hidden="true" class="shrink-0" focusable="false">
                        <rect x="2" y="15" width="6" height="11" fill="currentColor" />
                        <rect x="11" y="2" width="6" height="24" fill="currentColor" class="text-brass-500" />
                        <rect x="20" y="9" width="6" height="17" fill="currentColor" />
                    </svg>
                    <span class="flex flex-col leading-none">
                        <span class="text-[15px] font-bold tracking-[0.32em]">BORAK</span>
                        <span class="mt-1 text-[7.5px] font-semibold tracking-[0.34em] opacity-70">REAL ESTATE LTD.</span>
                    </span>
                </span>
            @endif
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
                                    <div class="mx-auto max-w-[1440px] px-5 py-10 md:px-10 xl:px-14">
                                        <div class="mega-panel__head">
                                            <p class="mega-panel__eyebrow">{{ $item->label }}</p>
                                            <a href="{{ $item->resolvedUrl() }}" class="mega-panel__overview link-line">
                                                <span>{{ $item->label }} overview</span>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                    <path d="M7 17 17 7M8 7h9v9" />
                                                </svg>
                                            </a>
                                        </div>

                                        <x-site.navigation-tree :items="$item->children" variant="mega" />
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
