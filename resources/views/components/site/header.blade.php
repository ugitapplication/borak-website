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

<header class="site-header">
    @if ($hasUtility)
        <div class="utility-bar">
            <div class="site-container utility-bar__inner">
                @if (filled($settings->tagline()))
                    <p class="utility-bar__note">{{ $settings->tagline() }}</p>
                @endif

                <x-site.utility-navigation :phone="$phone" :email="$email" />
            </div>
        </div>
    @endif

    <div class="site-container site-header__inner">
        <a href="{{ url('/') }}" class="site-header__brand">
            @if (filled($logo))
                <img src="{{ $logo }}" alt="{{ $siteName }}" class="site-header__logo">
            @else
                <span class="site-header__wordmark">{{ $siteName }}</span>
            @endif
        </a>

        <x-site.navigation :items="$navigation" />

        @if ($hasNavigation)
            <button
                type="button"
                class="site-header__toggle"
                aria-expanded="false"
                aria-controls="site-mobile-navigation"
                aria-label="Open menu"
                data-mobile-navigation-toggle
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>
        @endif
    </div>

    @if ($hasNavigation)
        <x-site.mobile-navigation :items="$navigation" :phone="$phone" :email="$email" />
    @endif
</header>
