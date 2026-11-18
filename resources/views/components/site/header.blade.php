@php
    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $logo = $settings->logoUrl();
    $navigation = app(\App\Support\Navigation\NavigationMenu::class)
        ->forLocation(\App\Models\NavigationItem::LOCATION_HEADER);
    $hasNavigation = $navigation->isNotEmpty();
@endphp

<header class="border-b border-line bg-surface">
    <div class="site-container flex h-16 items-center justify-between gap-6 md:h-20">
        <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-3 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
            @if (filled($logo))
                <img src="{{ $logo }}" alt="{{ $siteName }}" class="h-9 w-auto">
            @else
                <span class="text-base font-semibold tracking-[0.22em] text-ink uppercase">{{ $siteName }}</span>
            @endif
        </a>

        <x-site.navigation :items="$navigation" />

        @if ($hasNavigation)
            <button
                type="button"
                class="inline-flex h-11 w-11 items-center justify-center rounded-sm border border-line text-ink transition-colors hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:hidden"
                aria-expanded="false"
                aria-controls="site-mobile-navigation"
                aria-label="Menu"
                data-mobile-navigation-toggle
            >
                <svg data-mobile-navigation-icon="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
                <svg data-mobile-navigation-icon="close" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        @endif
    </div>

    <x-site.mobile-navigation :items="$navigation" />
</header>
