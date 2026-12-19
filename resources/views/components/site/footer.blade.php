@php
    use App\Models\NavigationItem;
    use App\Support\Navigation\NavigationMenu;
    use Illuminate\Support\Facades\Route;

    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $tagline = $settings->tagline();
    $lightLogo = $settings->logoLightUrl() ?? asset('images/borak-logo-light.svg');
    $contact = $settings->contact();
    $social = $settings->socialLinks();

    $footerNav = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_FOOTER);

    // The columns, band and legal links are managed through the footer
    // navigation location: root items carrying the matching system key
    // provide each group. Any root item without a known key renders as
    // its own column, so a CMS-managed link is never silently hidden.
    // Contact comes only from verified settings — never from invented
    // defaults.
    $columnKeys = [
        'company' => 'Company',
        'footer-projects' => 'Projects',
        'footer-investors' => 'Investors',
        'footer-governance' => 'Governance',
    ];

    $groups = [];
    $legalItems = collect();
    $regulatoryRoot = null;
    $regulatoryItems = collect();

    foreach ($footerNav as $item) {
        $key = $item->key ?? '';

        if (isset($columnKeys[$key])) {
            $groups[$key] = [
                'label' => $columnKeys[$key],
                'root' => $item,
                'items' => collect($item->children),
            ];
        } elseif ($key === 'legal') {
            // Legal links live in the bottom bar. The root only groups
            // them; it never renders as a link itself.
            $legalItems = collect($item->children);
        } elseif ($key === 'regulatory') {
            $regulatoryRoot = $item;
            $regulatoryItems = collect($item->children);
        } else {
            $groups['extra-'.$item->getKey()] = [
                'label' => $item->label,
                'root' => $item,
                'items' => $item->children->isNotEmpty() ? collect($item->children) : collect([$item]),
            ];
        }
    }

    // Keep the approved column order regardless of root sort order;
    // extra columns follow in menu order. A keyed column with no links
    // stays hidden, except Projects, whose root is the All projects link.
    $orderedGroups = collect($columnKeys)
        ->keys()
        ->filter(fn (string $key): bool => isset($groups[$key]))
        ->map(fn (string $key): array => $groups[$key])
        ->merge(collect($groups)->except(array_keys($columnKeys))->values())
        ->filter(fn (array $group): bool => $group['items']->isNotEmpty()
            || ($group['root']->key ?? '') === 'footer-projects')
        ->values();

    $hasAddress = filled($contact['address'] ?? null);
    $hasPhone = filled($contact['phone'] ?? null);
    $hasEmail = filled($contact['email'] ?? null);
    $hasSocial = is_array($social) && $social !== [];
    $hasContactGroup = $hasAddress || $hasPhone || $hasEmail || $hasSocial;
    $hasGroupLinks = $orderedGroups->isNotEmpty();
    $showSitemap = Route::has('sitemap.human');
@endphp

<footer class="site-footer">
    <div class="site-container site-footer__top">
        <div>
            <a href="{{ url('/') }}" aria-label="{{ $siteName }} — home"><img src="{{ $lightLogo }}" alt="{{ $siteName }}" class="site-footer__logo" width="146" height="97"></a>

            @if (filled($tagline))
                <p class="site-footer__tagline">{{ $tagline }}</p>
            @endif

            <p class="site-footer__since">Since 1991</p>

            @if (Route::has('buyers.index') || Route::has('landowners.index'))
                {{-- Buyers and Landowners are top-level audience doors, not
                     Company pages, so they live in the brand column. --}}
                <div class="site-footer__audience">
                    @if (Route::has('buyers.index'))
                        <a class="site-footer__audience-pill" href="{{ route('buyers.index') }}">
                            <span class="site-footer__audience-fill" aria-hidden="true"></span>
                            <span class="site-footer__audience-label">
                                <span>For buyers</span>
                                <span aria-hidden="true">For buyers</span>
                            </span>
                        </a>
                    @endif

                    @if (Route::has('landowners.index'))
                        <a class="site-footer__audience-pill" href="{{ route('landowners.index') }}">
                            <span class="site-footer__audience-fill" aria-hidden="true"></span>
                            <span class="site-footer__audience-label">
                                <span>For landowners</span>
                                <span aria-hidden="true">For landowners</span>
                            </span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        @if ($hasGroupLinks)
            <nav aria-label="Footer" class="site-footer__groups">
                @foreach ($orderedGroups as $group)
                    <div>
                        <h2 class="site-footer__heading">{{ $group['label'] }}</h2>

                        <ul class="site-footer__list">
                            @if (($group['root']->key ?? '') === 'footer-projects')
                                {{-- Category children are attached dynamically
                                     from admin-managed categories; the root
                                     itself is the All projects link. --}}
                                <li>
                                    <a href="{{ $group['root']->resolvedUrl() }}" class="site-footer__link">
                                        <x-site.roll-label>All projects</x-site.roll-label>
                                    </a>
                                </li>
                            @endif

                            @foreach ($group['items'] as $item)
                                @php
                                    $opensInNewTab = $item->opensInNewTab();
                                @endphp

                                <li>
                                    <a
                                        href="{{ $item->resolvedUrl() }}"
                                        class="site-footer__link"
                                        @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                                    >
                                        <x-site.roll-label>{{ $item->label }}</x-site.roll-label>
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
                        <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}"><x-site.roll-label>{{ $contact['phone'] }}</x-site.roll-label></a></p>
                    @endif

                    @if ($hasEmail)
                        <p><a href="mailto:{{ $contact['email'] }}"><x-site.roll-label>{{ $contact['email'] }}</x-site.roll-label></a></p>
                    @endif

                    @if ($hasSocial)
                        <ul class="site-footer__social">
                            @foreach ($social as $link)
                                <li>
                                    <x-site.social-icon :label="$link['label']" :url="$link['url']" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if ($regulatoryItems->isNotEmpty())
        {{-- External authorities get their own band, so nobody mistakes a
             regulator or exchange link for a Borak page. --}}
        <div class="site-footer__regulatory">
            <div class="site-container site-footer__regulatory-inner">
                <h2>{{ $regulatoryRoot?->label ?: 'Regulatory & Government' }}</h2>

                <ul>
                    @foreach ($regulatoryItems as $item)
                        @php
                            $opensInNewTab = $item->opensInNewTab();
                        @endphp

                        <li>
                            <a
                                href="{{ $item->resolvedUrl() }}"
                                @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                            >
                                <x-site.roll-label>{{ $item->label }}</x-site.roll-label>
                                @if ($opensInNewTab)<span class="ext" aria-hidden="true">↗</span><span class="sr-only"> (opens in a new tab)</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                <p class="site-footer__reg-note">These links lead to external regulator, exchange and government websites. Borak is not responsible for their content.</p>
            </div>
        </div>
    @endif

    <div class="site-footer__bottom">
        <div class="site-container site-footer__bottom-inner">
            <p>{{ str_replace(':year', (string) date('Y'), (string) config('site.copyright')) }}<span class="dot" aria-hidden="true">·</span>A concern of Unique Group</p>

            @if ($legalItems->isNotEmpty() || $showSitemap)
                <nav class="site-footer__legal" aria-label="Legal">
                    <ul>
                        @foreach ($legalItems as $item)
                            @php
                                $opensInNewTab = $item->opensInNewTab();
                            @endphp

                            <li>
                                <a
                                    href="{{ $item->resolvedUrl() }}"
                                    @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                                >
                                    <x-site.roll-label>{{ $item->label }}</x-site.roll-label>
                                    @if ($opensInNewTab)<span class="sr-only"> (opens in a new tab)</span>@endif
                                </a>
                            </li>
                        @endforeach

                        @if ($showSitemap)
                            <li>
                                <a href="{{ route('sitemap.human') }}">
                                    <x-site.roll-label>Sitemap</x-site.roll-label>
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>
            @endif

            <button class="site-footer__totop" type="button" data-footer-to-top>Back to top <span aria-hidden="true">↑</span></button>
        </div>
    </div>
</footer>
