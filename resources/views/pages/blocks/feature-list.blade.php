{{--
    What the company does — the feature list as a scroll-stepped stage.

    The section is the homepage's dark chapter: a deep navy band (the
    logo blue, deepened) between the light sections around it, in both
    its stage and panel renderings.

    On large screens, with two or more items and motion allowed, the
    section becomes a tall stage: the stage sticks while the visitor
    scrolls, and each service takes the stage in turn — photograph
    crossfading on the left, copy swapping on the right, a hairline
    progress rule filling beneath. The section header sits inside the
    stage frame there, so caption and content compose one screen.
    The scroll itself is never hijacked;
    the section is simply tall, and fast scrollers pass straight
    through. Everywhere else — small screens, reduced motion, no
    JavaScript, a single item — the same items render as plain panels:
    one item as a wide split panel, otherwise an even grid. Content is
    never hidden behind the stage: the fallback is the default markup
    and the stage replaces it only once its script runs.
--}}
@php
    use App\Models\Media;

    $items = collect((array) ($config['items'] ?? []))
        ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
        ->map(function (array $item) {
            $media = null;

            if (filled($item['image_media_id'] ?? null)) {
                $media = Media::query()
                    ->whereKey((int) $item['image_media_id'])
                    ->where('category', Media::CATEGORY_IMAGE)
                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                    ->first();
            }

            $item['media'] = $media;
            $item['has_link'] = filled($item['link_label'] ?? null) && filled($item['link_url'] ?? null);

            return $item;
        })
        ->values();

    $count = $items->count();
    $stageEnabled = $count >= 2 && ($config['presentation'] ?? 'stage') !== 'panels';
    $gridClass = match (true) {
        $count === 2, $count === 4 => 'sm:grid-cols-2',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
    $companyName = app(\App\Support\Settings\SettingsService::class)->companyName();
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
@endphp

@if ($count > 0)
    <section @if ($anchor !== null) id="{{ $anchor }}" @endif class="bg-surface-dark text-on-dark" data-block-uuid="{{ $block->uuid }}">
        <div id="wwd-header-{{ $block->uuid }}" class="site-container pt-16 md:pt-24">
            <div class="max-w-3xl" data-reveal>
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-on-dark">{{ $config['heading'] }}</h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-4 max-w-2xl text-lede leading-relaxed text-on-dark-muted">{{ $config['intro'] }}</p>
                @endif
            </div>
        </div>

        {{-- Default rendering: adaptive panels. --}}
        <div id="wwd-fallback-{{ $block->uuid }}" class="site-container pb-16 md:pb-24">
            @if ($count === 1)
                @php $item = $items->first(); @endphp
                <article class="mt-12 grid items-center gap-10 {{ $item['media'] ? 'lg:grid-cols-2' : 'max-w-3xl' }}" data-reveal>
                    @if ($item['media'])
                        <div class="aspect-[16/10] overflow-hidden bg-white/5">
                            <x-ui.image :media="$item['media']" :alt="$item['media']->displayAlt() ?? ''" sizes="(max-width: 1024px) 100vw, 50vw" class="h-full w-full object-cover" />
                        </div>
                    @endif
                    <div>
                        <h3 class="font-serif text-[1.9rem] leading-tight text-on-dark">{{ $item['title'] }}</h3>
                        @if (filled($item['description'] ?? null))
                            <p class="mt-3 leading-relaxed text-on-dark-muted">{{ $item['description'] }}</p>
                        @endif
                        @if ($item['has_link'])
                            <a href="{{ $item['link_url'] }}" class="link-line cta-arrow mt-5 text-[15px] font-medium text-on-dark">
                                {{ $item['link_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif
                    </div>
                </article>
            @else
                <div class="mt-12 grid gap-x-10 gap-y-12 {{ $gridClass }}">
                    @foreach ($items as $item)
                        {{-- Mobile is an editorial list item, not a shrunken
                             panel: a fixed-size thumbnail and the title sit
                             side by side, and the description runs the full
                             width underneath — a narrow text column beside
                             a photograph collapses under real, paragraph-
                             length descriptions. From sm up the panel is
                             the stacked photograph card. --}}
                        <article class="min-w-0" data-reveal @if (! $loop->first) style="transition-delay: {{ min($loop->index, 5) * 70 }}ms" @endif>
                            @if ($item['media'])
                                <div class="flex items-start gap-4 sm:block">
                                    <div class="group h-[104px] w-[104px] flex-none overflow-hidden bg-white/5 sm:aspect-[16/10] sm:h-auto sm:w-full">
                                        <x-ui.image :media="$item['media']" :alt="$item['media']->displayAlt() ?? ''" sizes="(max-width: 640px) 104px, (max-width: 1024px) 50vw, 33vw" class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" />
                                    </div>
                                    <h3 class="min-w-0 pt-1 font-serif text-[1.35rem] leading-snug text-on-dark sm:mt-5 sm:pt-0 sm:text-[1.45rem]">{{ $item['title'] }}</h3>
                                </div>
                            @else
                                {{-- No photograph: the item is a text card,
                                     not an empty media box wearing the
                                     company name as a placeholder. A short
                                     brand rule carries the design instead,
                                     and the card stays compact. --}}
                                <div class="border-t-2 border-brand-300 pt-5">
                                    <h3 class="font-serif text-[1.35rem] leading-snug text-on-dark sm:text-[1.45rem]">{{ $item['title'] }}</h3>
                                </div>
                            @endif
                            @if (filled($item['description'] ?? null))
                                <p class="mt-3 text-[15px] leading-relaxed text-on-dark-muted">{{ $item['description'] }}</p>
                            @endif
                            @if ($item['has_link'])
                                <a href="{{ $item['link_url'] }}" class="link-line cta-arrow mt-3 text-[15px] font-medium text-on-dark">
                                    {{ $item['link_label'] }}
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($stageEnabled)
            {{-- Scroll-stepped stage: large screens, motion allowed, JS on. --}}
            <div id="wwd-stage-{{ $block->uuid }}" class="relative hidden" style="height: {{ $count * 100 }}vh">
                <div class="sticky top-0 h-screen overflow-hidden">
                    <div class="flex h-full flex-col">
                        {{-- The section header lives inside the stage frame on
                             large screens, so the heading and the first item
                             compose one screen with no dead gap between the
                             caption and the content. The standalone header
                             above serves every other context and is hidden
                             here once the stage activates. --}}
                        <div class="site-container pt-24 lg:pt-28" aria-hidden="true">
                            <div class="max-w-3xl">
                                @if (filled($config['eyebrow'] ?? null))
                                    <p class="u-eyebrow u-eyebrow--on-dark">{{ $config['eyebrow'] }}</p>
                                @endif

                                <p class="mt-4 font-serif text-display font-normal text-balance text-on-dark">{{ $config['heading'] }}</p>

                                @if (filled($config['intro'] ?? null))
                                    <p class="mt-4 max-w-2xl text-lede leading-relaxed text-on-dark-muted">{{ $config['intro'] }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="site-container grid w-full flex-1 items-center gap-10 pb-20 lg:grid-cols-2 lg:gap-16">
                        <div class="relative aspect-[4/3] overflow-hidden bg-white/5">
                            @foreach ($items as $item)
                                <div
                                    data-stage-media
                                    class="absolute inset-0 transition-all duration-700 ease-out {{ $loop->first ? 'scale-100 opacity-100' : 'pointer-events-none scale-[1.04] opacity-0' }}"
                                >
                                    @if ($item['media'])
                                        <x-ui.image :media="$item['media']" :alt="$item['media']->displayAlt() ?? ''" sizes="50vw" class="h-full w-full object-cover" />
                                    @else
                                        <span class="flex h-full items-center justify-center px-6 text-center text-sm font-semibold tracking-[0.22em] text-on-dark-muted uppercase">{{ $companyName }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <div class="grid">
                                @foreach ($items as $item)
                                    <div
                                        data-stage-copy
                                        class="col-start-1 row-start-1 transition-all duration-500 ease-out {{ $loop->first ? 'translate-y-0 opacity-100' : 'pointer-events-none translate-y-3 opacity-0' }}"
                                    >
                                        <h3 class="font-serif text-[2.1rem] leading-tight text-balance text-on-dark">{{ $item['title'] }}</h3>
                                        @if (filled($item['description'] ?? null))
                                            <p class="mt-4 max-w-md text-lede leading-relaxed text-on-dark-muted">{{ $item['description'] }}</p>
                                        @endif
                                        @if ($item['has_link'])
                                            <a href="{{ $item['link_url'] }}" class="link-line cta-arrow mt-6 text-[15px] font-medium text-on-dark">
                                                {{ $item['link_label'] }}
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-12 h-px w-full max-w-md bg-white/15" aria-hidden="true">
                                <span data-stage-progress class="block h-px origin-left bg-brand-300" style="transform: scaleX(0)"></span>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                (function () {
                    var uuid = @json($block->uuid);
                    var stage = document.getElementById('wwd-stage-' + uuid);
                    var fallback = document.getElementById('wwd-fallback-' + uuid);
                    var header = document.getElementById('wwd-header-' + uuid);
                    if (!stage || !fallback) { return; }
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
                    if (!window.matchMedia('(min-width: 1024px)').matches) { return; }

                    stage.classList.add('lg:block');
                    fallback.classList.add('lg:hidden');
                    if (header) { header.classList.add('lg:hidden'); }

                    var medias = stage.querySelectorAll('[data-stage-media]');
                    var copies = stage.querySelectorAll('[data-stage-copy]');
                    var bar = stage.querySelector('[data-stage-progress]');
                    var active = 0;
                    var ticking = false;

                    function setPanel(list, index, onClasses, offClasses) {
                        list.forEach(function (el, i) {
                            var on = i === index;
                            onClasses.forEach(function (name) { el.classList.toggle(name, on); });
                            offClasses.forEach(function (name) { el.classList.toggle(name, !on); });
                        });
                    }

                    function update() {
                        ticking = false;
                        var rect = stage.getBoundingClientRect();
                        var total = stage.offsetHeight - window.innerHeight;
                        var progress = total > 0 ? Math.min(Math.max(-rect.top / total, 0), 1) : 0;
                        if (bar) { bar.style.transform = 'scaleX(' + progress + ')'; }
                        var index = Math.min(medias.length - 1, Math.floor(progress * medias.length));
                        if (index === active) { return; }
                        active = index;
                        setPanel(medias, index, ['opacity-100', 'scale-100'], ['opacity-0', 'scale-[1.04]', 'pointer-events-none']);
                        setPanel(copies, index, ['opacity-100', 'translate-y-0'], ['opacity-0', 'translate-y-3', 'pointer-events-none']);
                    }

                    window.addEventListener('scroll', function () {
                        if (!ticking) {
                            ticking = true;
                            window.requestAnimationFrame(update);
                        }
                    }, { passive: true });
                    window.addEventListener('resize', update);
                    update();
                })();
            </script>
        @endif
    </section>
@endif
