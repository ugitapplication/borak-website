@php
    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $tagline = $settings->tagline();
    $logo = $settings->logoUrl();
    $contact = $settings->contact();
    $social = $settings->socialLinks();
    $navigation = app(\App\Support\Navigation\NavigationMenu::class)
        ->forLocation(\App\Models\NavigationItem::LOCATION_FOOTER);

    $hasContact = filled($contact['phone'] ?? null)
        || filled($contact['email'] ?? null)
        || filled($contact['address'] ?? null);
@endphp

<footer class="border-t border-line bg-surface-subtle">
    <div class="site-container py-12 md:py-16">
        <div class="grid gap-10 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    @if (filled($logo))
                        <img src="{{ $logo }}" alt="{{ $siteName }}" class="h-8 w-auto">
                    @else
                        <span class="text-sm font-semibold tracking-[0.22em] text-ink uppercase">{{ $siteName }}</span>
                    @endif
                </div>

                @if (filled($tagline))
                    <p class="mt-4 max-w-sm text-sm leading-6 text-muted">{{ $tagline }}</p>
                @endif
            </div>

            @if ($navigation->isNotEmpty())
                <div class="md:col-span-3">
                    <h2 class="text-xs font-semibold tracking-[0.18em] text-muted uppercase">Explore</h2>
                    <nav aria-label="Footer" class="mt-4">
                        <x-site.navigation-tree :items="$navigation" variant="footer" />
                    </nav>
                </div>
            @endif

            @if ($hasContact || $social !== [])
                <div class="md:col-span-4">
                    <h2 class="text-xs font-semibold tracking-[0.18em] text-muted uppercase">Contact</h2>

                    @if ($hasContact)
                        <ul class="mt-4 space-y-2 text-sm text-muted">
                            @if (filled($contact['phone'] ?? null))
                                <li>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                        {{ $contact['phone'] }}
                                    </a>
                                </li>
                            @endif

                            @if (filled($contact['email'] ?? null))
                                <li>
                                    <a href="mailto:{{ $contact['email'] }}" class="transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                                        {{ $contact['email'] }}
                                    </a>
                                </li>
                            @endif

                            @if (filled($contact['address'] ?? null))
                                <li>
                                    <address class="not-italic">{{ $contact['address'] }}</address>
                                </li>
                            @endif
                        </ul>
                    @endif

                    @if ($social !== [])
                        <ul class="mt-6 flex flex-wrap gap-4">
                            @foreach ($social as $link)
                                <li>
                                    <a
                                        href="{{ $link['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-sm text-ink transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                                    >
                                        {{ $link['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="border-t border-line">
        <div class="site-container py-5">
            <p class="text-xs text-muted">{{ str_replace(':year', (string) date('Y'), (string) config('site.copyright')) }}</p>
        </div>
    </div>
</footer>
