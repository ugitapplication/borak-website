{{--
    Landmarks — a full-bleed showcase of Borak's renowned landmarks.

    One landmark per slide, click-driven (no auto-advance). With a
    single landmark the pager hides; with no landmarks the section
    renders nothing at all.

    Landmarks are for SHOWING, not selling — the Westin is a hotel
    and the Unique Trade Centre a commercial complex — so the Explore
    button renders only when BOTH a label and a URL are set in admin,
    never as a dead link.

    Photographs: the photo picked per landmark in admin; with no
    photo, the Media Library image titled "Landmarks — {name}"; else
    a bundled placeholder tower photograph (stock, not the real
    building — the company supplies the real photographs before
    go-live). Westin falls back to the curved glass tower,
    UTC to the commercial tower.

    Arch: this section carries data-arch (Trust's leader container
    has pb-40 md:pb-48, so the 7.5rem overlap fits), and it ends with
    pb-40 md:pb-48 below the pager because Architecture — the next
    section — also carries data-arch and would otherwise cover the
    pager. The pager sits BELOW the photo, never overlaid on it, for
    the same reason. No dome on the title itself: the title overlaps
    the photo by negative margin, not by arch.
--}}
@php
    use App\Models\Media;
    use App\Support\Blocks\Types\LandmarksBlock;

    // CMS config only — no defaults fallback here. A block whose
    // stored repeater is empty renders nothing (the defaults live in
    // LandmarksBlock::defaultConfig and in the seeder, so a fresh
    // block still shows the two landmarks).
    $landmarks = array_values(array_filter(
        (array) ($config['landmarks'] ?? []),
        fn ($item) => is_array($item)
            && trim((string) ($item['name'] ?? '')) !== ''
            && trim((string) ($item['category'] ?? '')) !== ''
            && trim((string) ($item['description'] ?? '')) !== '',
    ));

    $count = count($landmarks);

    // Bundled placeholder photographs, in default order (Westin first,
    // UTC second). Stock towers, not the real buildings.
    $fallbacks = [
        ['path' => 'images/location-unique-heights.jpg', 'width' => 766, 'height' => 617, 'alt' => 'Glass tower — placeholder photograph for The Westin Dhaka'],
        ['path' => 'images/architecture-biz-centre.jpg', 'width' => 1067, 'height' => 713, 'alt' => 'Commercial tower — placeholder photograph for Unique Trade Centre'],
    ];

    foreach ($landmarks as $index => $item) {
        $media = null;
        $photoId = $item['photo_media_id'] ?? null;

        if ($photoId !== null) {
            $picked = Media::query()->whereKey((int) $photoId)->first();
            $media = $picked instanceof Media && $picked->isImage() ? $picked : null;
        }

        if ($media === null) {
            $media = Media::query()
                ->where('title', 'Landmarks — '.$item['name'])
                ->where('category', Media::CATEGORY_IMAGE)
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->first();
        }

        $landmarks[$index]['media'] = $media;
        $landmarks[$index]['fallback'] = $fallbacks[$index % count($fallbacks)];
    }
@endphp

@if ($count > 0)
    <section id="landmarks-{{ $block->uuid }}" class="landmarks-era bg-era-sky text-ink" data-landmarks data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
        <div data-landmarks-slides aria-live="polite">
            @foreach ($landmarks as $index => $item)
                <article
                    class="landmarks-era__slide{{ $index === 0 ? ' is-active' : '' }}"
                    data-landmarks-slide="{{ $index }}"
                    aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                >
                    <div class="site-container pt-24 md:pt-40">
                        <div class="flex flex-wrap justify-between gap-x-12 gap-y-8" data-reveal>
                            <div class="flex gap-10 md:gap-16">
                                @if (filled($item['levels'] ?? null))
                                    <div>
                                        <p class="u-eyebrow">Levels</p>
                                        <p class="mt-2 font-sans text-4xl leading-none text-era-navy md:text-5xl">{{ $item['levels'] }}</p>
                                    </div>
                                @endif
                                @if (filled($item['category_label'] ?? null))
                                    <div>
                                        <p class="u-eyebrow">Category</p>
                                        <p class="mt-2 font-serif text-3xl leading-tight text-era-navy md:text-4xl">{{ $item['category_label'] }}</p>
                                    </div>
                                @endif
                            </div>
                            <div class="max-w-xl">
                                <p class="text-lg leading-8 text-ink">{{ $item['description'] }}</p>
                                @if (filled($item['button_label'] ?? null) && filled($item['button_url'] ?? null))
                                    <a href="{{ $item['button_url'] }}" class="landmarks-era__button mt-6" data-reveal>
                                        <span class="landmarks-era__button-fill" aria-hidden="true"></span>
                                        <span class="landmarks-era__button-label">
                                            <span>{{ $item['button_label'] }}</span>
                                            <span aria-hidden="true">{{ $item['button_label'] }}</span>
                                        </span>
                                    </a>
                                @endif
                            </div>
                        </div>
                        <h2 class="landmarks-era__title font-display text-[clamp(2.75rem,13vw,12rem)] leading-[0.9] tracking-[-0.01em] text-center uppercase text-balance text-era-navy">{{ $item['category'] }}</h2>
                    </div>
                    <div class="landmarks-era__media relative z-[1] aspect-[4/3] overflow-hidden bg-surface-subtle md:aspect-[16/9]">
                        @if ($item['media'] !== null)
                            <x-ui.image :media="$item['media']" alt="{{ $item['name'] }}" loading="lazy" decoding="async" sizes="100vw" class="h-full w-full object-cover" />
                        @else
                            <img src="{{ asset($item['fallback']['path']) }}" width="{{ $item['fallback']['width'] }}" height="{{ $item['fallback']['height'] }}" alt="{{ $item['fallback']['alt'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="site-container">
            <div class="flex items-center gap-4 pb-40 pt-10 md:pb-48 md:pt-14" data-landmarks-pager>
                @if ($count > 1)
                    <p class="font-serif text-lg whitespace-nowrap text-ink"><span data-landmarks-index>01</span><span class="text-muted"> / {{ str_pad((string) $count, 2, '0', STR_PAD_LEFT) }}</span></p>
                    <div class="relative h-px flex-1 bg-ink/20" aria-hidden="true">
                        <span class="landmarks-era__progress-fill" data-landmarks-progress style="width: {{ (int) round(100 / $count) }}%"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            aria-label="Previous landmark"
                            class="landmarks-era__arrow"
                            data-landmarks-prev
                        >&larr;</button>
                        <button
                            type="button"
                            aria-label="Next landmark"
                            class="landmarks-era__arrow"
                            data-landmarks-next
                        >&rarr;</button>
                    </div>
                @endif
            </div>
        </div>

        <script>
            (function () {
                var section = document.getElementById('landmarks-{{ $block->uuid }}');
                if (!section) { return; }

                var slides = Array.prototype.slice.call(section.querySelectorAll('[data-landmarks-slide]'));
                if (slides.length === 0) { return; }

                var slidesWrap = section.querySelector('[data-landmarks-slides]');
                var indexEl = section.querySelector('[data-landmarks-index]');
                var progress = section.querySelector('[data-landmarks-progress]');
                var prev = section.querySelector('[data-landmarks-prev]');
                var next = section.querySelector('[data-landmarks-next]');
                var current = 0;
                var interacted = false;

                function show(n) {
                    current = ((n % slides.length) + slides.length) % slides.length;

                    slides.forEach(function (slide, i) {
                        var active = i === current;
                        slide.classList.toggle('is-active', active);
                        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
                    });

                    if (indexEl) {
                        indexEl.textContent = String(current + 1).padStart(2, '0');
                    }

                    if (progress) {
                        progress.style.width = (((current + 1) / slides.length) * 100) + '%';
                    }
                }

                function markInteracted() {
                    interacted = true;
                }

                if (prev) { prev.addEventListener('click', function () { markInteracted(); show(current - 1); }); }
                if (next) { next.addEventListener('click', function () { markInteracted(); show(current + 1); }); }

                // Touch swipe: a horizontal swipe advances, vertical scrolling stays native.
                if (slidesWrap) {
                    var touchX = null;
                    var touchY = null;

                    slidesWrap.addEventListener('touchstart', function (event) {
                        var touch = event.changedTouches[0];
                        touchX = touch.clientX;
                        touchY = touch.clientY;
                    }, { passive: true });

                    slidesWrap.addEventListener('touchend', function (event) {
                        if (touchX === null || touchY === null) { return; }

                        var touch = event.changedTouches[0];
                        var dx = touch.clientX - touchX;
                        var dy = touch.clientY - touchY;
                        touchX = null;
                        touchY = null;

                        if (Math.abs(dx) <= Math.abs(dy) || Math.abs(dx) <= 50) { return; }

                        markInteracted();
                        show(current + (dx < 0 ? 1 : -1));
                    }, { passive: true });
                }

                // Arrow keys, only while focus is inside this section.
                section.addEventListener('keydown', function (event) {
                    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') { return; }

                    event.preventDefault();
                    markInteracted();
                    show(current + (event.key === 'ArrowRight' ? 1 : -1));
                });

                // One advance when the section first scrolls into view — never
                // after the visitor has driven the slider, and never under
                // reduced motion (the fade is neutralised there too).
                if (slides.length > 1 && 'IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
                    var advanced = false;
                    var observer = new IntersectionObserver(function (entries) {
                        if (advanced || interacted || !entries[0].isIntersecting) { return; }

                        advanced = true;
                        observer.disconnect();

                        window.setTimeout(function () {
                            if (interacted) { return; }
                            show(current + 1);
                        }, 1200);
                    }, { threshold: 0.5 });

                    observer.observe(section);
                }
            })();
        </script>
    </section>
@endif
