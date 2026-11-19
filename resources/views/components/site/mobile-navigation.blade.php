@props([
    'items' => [],
    'phone' => null,
    'email' => null,
])

@php
    $items = collect($items);

    $investorRoute = collect(config('site.utility_navigation', []))
        ->first(fn (mixed $entry): bool => is_array($entry)
            && filled($entry['route'] ?? null)
            && Route::has($entry['route']));
@endphp

@if ($items->isNotEmpty())
    <div
        id="site-mobile-navigation"
        class="mobile-nav"
        role="dialog"
        aria-modal="true"
        aria-label="Mobile navigation"
        hidden
        data-mobile-navigation
    >
        <div class="mobile-nav__bar">
            <span class="site-header__wordmark">{{ app(\App\Support\Settings\SettingsService::class)->companyName() }}</span>

            <button type="button" class="mobile-nav__close" aria-label="Close menu" data-mobile-navigation-close>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="mobile-nav__body">
            <nav aria-label="Mobile primary">
                <x-site.navigation-tree :items="$items" variant="mobile" />
            </nav>

            @if ($investorRoute !== null || filled($phone) || filled($email))
                <div class="mobile-nav__contact">
                    <p class="kicker">Contact</p>

                    @if ($investorRoute !== null)
                        <p>
                            <a href="{{ route($investorRoute['route']) }}">{{ $investorRoute['label'] }}</a>
                        </p>
                    @endif

                    @if (filled($phone))
                        <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>
                    @endif

                    @if (filled($email))
                        <p><a href="mailto:{{ $email }}">{{ $email }}</a></p>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endif
