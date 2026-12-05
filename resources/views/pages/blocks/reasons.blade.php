{{--
    Three Reasons — ERA pinned slider (Phase 3).

    Three reasons to choose Borak, swapped by scroll inside a pinned
    section: Real-Life Location / Built to stay / Boutique concept.
    The wording is the Arena template's BENEFITS copy, adapted to
    Borak/Dhaka — a PLACEHOLDER until HASAN approves Borak's own
    wording (port plan §5 Q2). It states no facts beyond "since
    1991" and the three Dhaka addresses.

    Photographs: Media Library images titled "Reasons — Real-Life
    Location", "Reasons — Built to Stay", "Reasons — Boutique
    Concept", else the bundled photographs in public/images.

    Motion: the section is 300vh with a sticky 100vh stage on
    desktop; a small script maps scroll progress to the active
    slide. On mobile (≤1023px) and under prefers-reduced-motion the
    pin is off: all three reasons stack, fully visible, no JS
    needed. Visibility never depends on JS — a slide without
    .is-active is only hidden on desktop with JS running.
--}}
@php
    use App\Models\Media;

    $reasons = [
        [
            'id' => 'location',
            'title' => ['Real-Life', 'Location'],
            'desc' => 'Nestled in Banani, Gulshan and Baridhara — Dhaka\u2019s most established addresses — Borak Real Estate offers a rare balance of seclusion and seamless access to the city\u2019s finest schools, clubs and business districts.',
            'cap' => 'Designed as a community, not a complex',
            'media_title' => 'Reasons — Real-Life Location',
            'fallback' => 'images/reasons-location.jpg',
            'fallback_width' => 883,
            'fallback_height' => 1157,
            'fallback_alt' => 'Borak Mehnur — Banani, Dhaka',
        ],
        [
            'id' => 'built',
            'title' => ['Built', 'to stay'],
            'desc' => 'Drawing on three decades of craft, the design blends contemporary architecture with natural materials, lush landscaping and thoughtfully planned spaces.',
            'cap' => 'Designed as a community, not a complex',
            'media_title' => 'Reasons — Built to Stay',
            'fallback' => 'images/reasons-built.jpg',
            'fallback_width' => 1176,
            'fallback_height' => 1600,
            'fallback_alt' => 'Landscaped terraces and natural materials',
        ],
        [
            'id' => 'boutique',
            'title' => ['Boutique', 'concept'],
            'desc' => 'A curated portfolio of residences, commercial towers and five-star hotels — each designed around privacy, wellbeing and timeless urban living.',
            'cap' => 'Designed as a community, not a complex',
            'media_title' => 'Reasons — Boutique Concept',
            'fallback' => 'images/reasons-boutique.jpg',
            'fallback_width' => 1600,
            'fallback_height' => 1600,
            'fallback_alt' => 'A Borak address in Dhaka',
        ],
    ];

    foreach ($reasons as $index => $reason) {
        $reasons[$index]['media'] = Media::query()
            ->where('title', $reason['media_title'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }
@endphp

<section id="reasons-{{ $block->uuid }}" class="reasons-era bg-era-cream text-ink" data-reasons data-arch data-pinned-progress data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="reasons-era__sticky">
        <div class="site-container flex h-full flex-col justify-center pt-16 pb-40 md:pt-24 md:pb-48">
            <p class="u-eyebrow" data-reveal>Three reasons to choose Borak</p>

            <div class="reasons-era__stage relative mt-8 grow">
                @foreach ($reasons as $index => $reason)
                    <article
                        class="reasons-era__slide{{ $index === 0 ? ' is-active' : '' }}"
                        data-reasons-slide="{{ $index }}"
                        aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                    >
                        <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                            <div>
                                <h2 class="font-serif text-display font-normal text-balance text-ink">
                                    @foreach ($reason['title'] as $line)
                                        <span class="block">{{ $line }}</span>
                                    @endforeach
                                </h2>
                                <p class="mt-6 max-w-xl text-lede leading-relaxed text-muted">{{ $reason['desc'] }}</p>
                                <p class="mt-6 text-sm font-semibold tracking-[0.14em] text-ink uppercase">{{ $reason['cap'] }}</p>
                            </div>
                            <div class="overflow-hidden bg-surface-subtle">
                                @if ($reason['media'] !== null)
                                    <x-ui.image :media="$reason['media']" alt="{{ $reason['fallback_alt'] }}" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 50vw" class="aspect-[4/5] w-full object-cover" />
                                @else
                                    <img src="{{ asset($reason['fallback']) }}" width="{{ $reason['fallback_width'] }}" height="{{ $reason['fallback_height'] }}" alt="{{ $reason['fallback_alt'] }}" loading="lazy" decoding="async" class="aspect-[4/5] w-full object-cover">
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10 flex items-center gap-4" data-reasons-nav>
                <p class="font-serif text-lg text-ink" aria-live="polite"><span data-reasons-index>01</span><span class="text-muted"> / 03</span></p>
                <div class="flex items-center gap-2" role="tablist" aria-label="Reasons">
                    @foreach ($reasons as $index => $reason)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-label="{{ implode(' ', $reason['title']) }}"
                            class="reasons-era__dot{{ $index === 0 ? ' is-active' : '' }}"
                            data-reasons-dot="{{ $index }}"
                        ></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('reasons-{{ $block->uuid }}');
            if (!section) { return; }

            var slides = Array.prototype.slice.call(section.querySelectorAll('[data-reasons-slide]'));
            var dots = Array.prototype.slice.call(section.querySelectorAll('[data-reasons-dot]'));
            var indexLabel = section.querySelector('[data-reasons-index]');
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var desktop = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile and reduced motion: the CSS stacks all three
            // reasons, fully visible — nothing to swap.
            if (reducedMotion || !desktop) { return; }

            // The pinned layout only applies with JS running: without
            // it the slides stay stacked and readable.
            section.classList.add('reasons-era--js');

            var active = 0;

            function show(index) {
                index = Math.min(slides.length - 1, Math.max(0, index));
                if (index === active) { return; }
                active = index;

                slides.forEach(function (slide, i) {
                    slide.classList.toggle('is-active', i === index);
                    slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
                });
                dots.forEach(function (dot, i) {
                    dot.classList.toggle('is-active', i === index);
                    dot.setAttribute('aria-selected', i === index ? 'true' : 'false');
                });
                if (indexLabel) {
                    indexLabel.textContent = '0' + (index + 1);
                }
            }

            var ticking = false;

            function update() {
                ticking = false;
                var rect = section.getBoundingClientRect();
                var total = rect.height - window.innerHeight;
                var progress = total > 0
                    ? Math.min(1, Math.max(0, -rect.top / total))
                    : 0;
                show(Math.min(slides.length - 1, Math.floor(progress * slides.length)));
            }

            function schedule() {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(update);
                }
            }

            window.addEventListener('scroll', schedule, { passive: true });
            window.addEventListener('resize', schedule);
            update();

            dots.forEach(function (dot, i) {
                dot.addEventListener('click', function () {
                    var rect = section.getBoundingClientRect();
                    var total = rect.height - window.innerHeight;
                    var target = section.getBoundingClientRect().top + window.scrollY + (total * (i + 0.5)) / slides.length;
                    window.scrollTo({ top: target, behavior: reducedMotion ? 'auto' : 'smooth' });
                });
            });
        })();
    </script>
</section>
