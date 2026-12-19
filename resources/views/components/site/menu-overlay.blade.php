@props([
    'items' => [],
    'phone' => null,
    'email' => null,
])

@php
    $items = collect($items);
    $settings = app(\App\Support\Settings\SettingsService::class);
    $siteName = $settings->companyName();
    $address = $settings->registeredAddress();
    $phones = collect([$phone])->merge($settings->additionalPhones())->filter()->values();
    $socials = collect($settings->socialLinks())->filter(fn (mixed $link): bool => is_array($link) && filled($link['url'] ?? null));
@endphp

@if ($items->isNotEmpty() || $phones->isNotEmpty() || filled($email))
    <div
        id="site-menu-overlay"
        class="menu-overlay"
        data-lenis-prevent
        role="dialog"
        aria-modal="true"
        aria-label="Site menu"
        aria-hidden="true"
        data-menu-overlay
        data-open="false"
    >
        <div class="grain pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto flex min-h-full max-w-[1440px] flex-col px-5 md:px-10 xl:px-14">
            <div class="menu-overlay__header">
                <div class="grain pointer-events-none absolute inset-0" aria-hidden="true"></div>

                <div class="flex h-16 shrink-0 items-center justify-between md:h-20">
                    <a href="{{ url('/') }}" class="site-header__brand" aria-label="{{ $siteName }} — home" data-menu-close-link>
                        <x-site.circular-logo />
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

                <div class="menu-overlay__title" style="--menu-delay: 110ms" aria-hidden="true">
                    <span class="menu-overlay__title-script">The</span>
                    <span class="menu-overlay__title-main">Menu</span>
                </div>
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

                                    <a
                                        href="{{ $item->resolvedUrl() }}"
                                        @if ($item->isCurrent()) aria-current="page" @endif
                                        @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif
                                        class="group flex min-w-0 flex-1 items-center gap-4 py-1.5"
                                        data-menu-close-link
                                    >
                                        <span class="roll font-serif text-[2.5rem] leading-[0.95] tracking-[-0.01em] sm:text-[3.4rem] lg:text-[4rem]">
                                            <span class="roll__t">{{ $item->label }}</span>
                                            <span class="roll__t roll__t--2" aria-hidden="true">{{ $item->label }}</span>
                                        </span>
                                        <svg class="hidden shrink-0 translate-y-1 opacity-0 transition-all duration-500 ease-out-expo group-hover:translate-y-0 group-hover:opacity-100 sm:block" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                            <path d="M7 17 17 7M8 7h9v9" />
                                        </svg>

                                        @if ($item->opensInNewTab())
                                            <span class="sr-only"> (opens in a new tab)</span>
                                        @endif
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
                                            <div class="mb-5 ml-9 mt-1 sm:ml-11">
                                                <x-site.navigation-tree :items="$item->children" />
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
                            <p class="menu-overlay__aside-label"><span class="roll"><span class="roll__t">Visit</span><span class="roll__t roll__t--2" aria-hidden="true">Visit</span></span></p>
                            <p class="leading-relaxed text-on-dark/80">{{ $address }}</p>
                        </div>
                    @endif

                    @if ($phones->isNotEmpty())
                        <div>
                            <p class="menu-overlay__aside-label"><span class="roll"><span class="roll__t">Call</span><span class="roll__t roll__t--2" aria-hidden="true">Call</span></span></p>
                            @foreach ($phones as $phoneNumber)
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $phoneNumber) }}" class="block text-on-dark/80 transition-colors hover:text-on-dark">{{ $phoneNumber }}</a>
                            @endforeach
                        </div>
                    @endif

                    @if (filled($email))
                        <div>
                            <p class="menu-overlay__aside-label"><span class="roll"><span class="roll__t">Write</span><span class="roll__t roll__t--2" aria-hidden="true">Write</span></span></p>
                            <a href="mailto:{{ $email }}" class="text-on-dark/80 transition-colors hover:text-on-dark">{{ $email }}</a>
                        </div>
                    @endif
                </aside>
            </div>

            <div class="menu-overlay__footer">
                <span>A concern of Unique Group · Est. 1991</span>

                @if ($socials->isNotEmpty())
                    <div class="flex flex-wrap gap-3">
                        @foreach ($socials as $social)
                            <x-site.social-icon :label="$social['label']" :url="$social['url']" />
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
