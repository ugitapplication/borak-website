@php
    use App\Models\NavigationItem;
    use App\Support\Navigation\NavigationMenu;
    use Illuminate\Support\Str;

    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $tagline = $settings->tagline();
    $logo = $settings->logoUrl();
    $contact = $settings->contact();
    $social = $settings->socialLinks();
    $ipoStatus = (string) config('site.ipo_status');

    $footerNav = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_FOOTER);

    // The footer renders five visual groups: Company, Projects, Investors,
    // Legal and Contact. The first four are managed through the footer
    // navigation location. Root items labelled Company/Projects/Investors/Legal
    // provide those groups. Any unmatched root items are kept in Legal so a
    // CMS-managed link is never silently hidden. Contact comes only from
    // verified settings — never from invented defaults.
    $groups = [
        'Company' => collect(),
        'Projects' => collect(),
        'Investors' => collect(),
        'Legal' => collect(),
    ];

    $unmatched = collect();

    foreach ($footerNav as $item) {
        $key = (string) Str::of($item->label)->trim()->lower()->ucfirst();

        if (array_key_exists($key, $groups)) {
            $groups[$key] = $item->children->isNotEmpty() ? collect($item->children) : collect([$item]);
        } else {
            $unmatched->push($item);
        }
    }

    if ($unmatched->isNotEmpty()) {
        $groups['Legal'] = $groups['Legal']->merge($unmatched)->unique('id')->values();
    }

    $hasAddress = filled($contact['address'] ?? null);
    $hasPhone = filled($contact['phone'] ?? null);
    $hasEmail = filled($contact['email'] ?? null);
    $hasSocial = is_array($social) && $social !== [];
    $hasContactGroup = $hasAddress || $hasPhone || $hasEmail || $hasSocial;
    $visibleGroups = collect($groups)->filter(
        fn (Illuminate\Support\Collection $items): bool => $items->isNotEmpty(),
    );
    $hasGroupLinks = $visibleGroups->isNotEmpty();
@endphp

<footer class="site-footer">
    <div class="site-container site-footer__top">
        <div>
            @if (filled($logo))
                <img src="{{ $logo }}" alt="{{ $siteName }}" class="site-footer__logo">
            @else
                <p class="site-footer__brand-mark">{{ $siteName }}</p>
            @endif

            @if (filled($tagline))
                <p class="site-footer__tagline">{{ $tagline }}</p>
            @endif

            @if (filled($ipoStatus))
                <p class="site-footer__ipo">{{ $ipoStatus }}</p>
            @endif
        </div>

        @if ($hasGroupLinks)
            <nav aria-label="Footer" class="site-footer__groups">
                @foreach ($visibleGroups as $groupLabel => $groupItems)
                    <div>
                        <h2 class="site-footer__heading">{{ $groupLabel }}</h2>

                        <ul class="site-footer__list">
                            @foreach ($groupItems as $item)
                                @php
                                    $opensInNewTab = $item->opensInNewTab();
                                @endphp

                                <li>
                                    <a
                                        href="{{ $item->resolvedUrl() }}"
                                        class="site-footer__link"
                                        @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                                    >
                                        {{ $item->label }}
                                        @if ($opensInNewTab)<span class="sr-only"> (opens in a new tab)</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        @endif

        @if ($hasContactGroup)
            <div>
                <h2 class="site-footer__heading">Contact</h2>

                <div class="site-footer__contact">
                    @if ($hasAddress)
                        <address>{{ $contact['address'] }}</address>
                    @endif

                    @if ($hasPhone)
                        <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></p>
                    @endif

                    @if ($hasEmail)
                        <p><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></p>
                    @endif

                    @if ($hasSocial)
                        <ul class="site-footer__list site-footer__social">
                            @foreach ($social as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">
                                        {{ $link['label'] }}
                                        <span class="sr-only"> (opens in a new tab)</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="site-footer__bottom">
        <div class="site-container site-footer__bottom-inner">
            <p>{{ str_replace(':year', (string) date('Y'), (string) config('site.copyright')) }}</p>
        </div>
    </div>
</footer>
