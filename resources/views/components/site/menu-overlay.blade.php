@props([
    'items' => [],
    'phone' => null,
    'email' => null,
])

@php
    $items = collect($items);
    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $logo = $settings->logoUrl();
    $address = $settings->registeredAddress();
    $phones = collect([$phone])->merge($settings->additionalPhones())->filter()->values();
    $socials = collect($settings->socialLinks())->filter(fn (mixed $link): bool => is_array($link) && filled($link['url'] ?? null));
@endphp

@if ($items->isNotEmpty() || $phones->isNotEmpty() || filled($email))
    <div
        id="site-menu-overlay"
        class="menu-overlay"
        role="dialog"
        aria-modal="true"
        aria-label="Site menu"
        aria-hidden="true"
        data-menu-overlay
        data-open="false"
    >
        <div class="grain pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto flex min-h-full max-w-[1440px] flex-col px-5 md:px-10 xl:px-14">
            <div class="flex h-16 shrink-0 items-center justify-between md:h-20">
                <a href="{{ url('/') }}" aria-label="{{ $siteName }} — home" data-menu-close-link>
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

                <button type="button" class="menu-overlay__close" aria-label="Close menu" data-menu-close>
                    <span class="menu-overlay__close-label">Close</span>
                    <span class="menu-overlay__close-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </span>
                </button>
            </div>

            <div class="flex flex-1 flex-col justify-center gap-10 py-8 lg:flex-row lg:items-center lg:justify-between lg:gap-20 lg:py-10">
                <nav aria-label="Menu" class="lg:max-w-2xl lg:flex-1">
                    <ul>
                        @foreach ($items as $index => $item)
                            @php
                                $hasChildren = $item->children->isNotEmpty();
                                $key = (string) $item->getKey();
                            @endphp

                            <li
                                class="menu-overlay__item"
                                style="--menu-delay: {{ 160 + $index * 50 }}ms"
                                @if ($hasChildren) data-menu-section="{{ $key }}" @endif
                            >
                                <div class="flex items-center gap-4 sm:gap-6">
                                    <span class="w-5 text-[10px] tracking-[0.3em] text-on-dark/35">0{{ $index + 1 }}</span>

                                    <a href="{{ $item->resolvedUrl() }}" class="group flex min-w-0 flex-1 items-center gap-4 py-1.5" data-menu-close-link>
                                        <span class="font-serif text-[2.5rem] leading-[0.95] tracking-[-0.01em] transition-colors duration-300 group-hover:text-brass-300 sm:text-[3.4rem] lg:text-[4rem]">{{ $item->label }}</span>
                                        <svg class="hidden shrink-0 translate-y-1 opacity-0 transition-all duration-500 ease-out-expo group-hover:translate-y-0 group-hover:opacity-100 sm:block" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                            <path d="M7 17 17 7M8 7h9v9" />
                                        </svg>
                                    </a>

                                    @if ($hasChildren)
                                        <button
                                            type="button"
                                            class="menu-overlay__expand"
                                            aria-expanded="false"
                                            aria-label="Show {{ $item->label }} pages"
                                            data-menu-expand="{{ $key }}"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                <path d="M12 5v14M5 12h14" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>

                                @if ($hasChildren)
                                    <div class="menu-overlay__children">
                                        <div class="menu-overlay__children-inner">
                                            <div class="mb-5 ml-9 mt-1 border-l border-white/15 pl-5 sm:ml-11">
                                                <a href="{{ $item->resolvedUrl() }}" class="menu-overlay__sublink" data-menu-close-link>Overview</a>

                                                <x-site.navigation-tree :items="$item->children" variant="overlay" />
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <aside
                    class="menu-overlay__aside"
                    style="--menu-delay: {{ 160 + ($items->count() + 1) * 50 }}ms"
                >
                    @if (filled($address))
                        <div>
                            <p class="menu-overlay__aside-label">Visit</p>
                            <p class="leading-relaxed text-on-dark/80">{{ $address }}</p>
                        </div>
                    @endif

                    @if ($phones->isNotEmpty())
                        <div>
                            <p class="menu-overlay__aside-label">Call</p>
                            @foreach ($phones as $phoneNumber)
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $phoneNumber) }}" class="block text-on-dark/80 transition-colors hover:text-on-dark">{{ $phoneNumber }}</a>
                            @endforeach
                        </div>
                    @endif

                    @if (filled($email))
                        <div>
                            <p class="menu-overlay__aside-label">Write</p>
                            <a href="mailto:{{ $email }}" class="text-on-dark/80 transition-colors hover:text-on-dark">{{ $email }}</a>
                        </div>
                    @endif
                </aside>
            </div>

            <div class="menu-overlay__footer">
                <span>A concern of Unique Group · Est. 1991</span>

                @if ($socials->isNotEmpty())
                    <div class="flex gap-6">
                        @foreach ($socials as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noreferrer" class="transition-colors hover:text-on-dark">{{ $social['label'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
