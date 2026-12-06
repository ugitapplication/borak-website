{{--
    Three Reasons — ERA pinned slider (Phase 3).

    Reasons to choose Borak, swapped by scroll inside a pinned
    section. CMS-driven: the reasons come from the block config
    (a repeater in admin), so the editor can add, remove and
    reorder them — the section works with 2, 3, 4 or any number up
    to 6. The pin height, the progress pager and the rotating badge
    all derive from the actual count, never a hard-coded 3.

    The wording ships as the Arena template's BENEFITS copy, adapted
    to Borak/Dhaka — a PLACEHOLDER until HASAN approves Borak's own
    wording (port plan §5 Q2). It states no facts beyond "since
    1991" and the three Dhaka addresses.

    Photographs: the photo picked per reason in admin; with no photo,
    the Media Library image titled "Reasons — {title}"; else a
    bundled photograph in public/images.

    Motion: the section is (count × 100vh + 100vh) with a sticky
    100vh stage on desktop (100vh dwell per reason, the template's
    pin length); a small script maps scroll progress to the active
    slide. Each slide change replays the template's motion, wired
    into the existing systems — never a rebuild: the title rises
    word by word behind its mask (the shared .word-mask system,
    1.25s, staggered 90ms), the image settles from scale 1.14 over
    1.8s, the description and caption rise + fade with a 0.25s
    delay, and the pager is a progress line with prev/next arrows
    plus a slowly rotating circular badge. The dome stays capped at
    200px (800px would cover the Doors kicker below). The slide is
    a STACKED, CENTRED single column — huge title on top, then a
    wide landscape photo, then the description below it (the ERA
    reference layout) — never a 2-col grid: the portrait image
    overflowed the 100vh stage and the pager cut through the
    description. The photo is a flexible landscape frame (flex-1,
    capped) so the whole slide always fits the stage and the pager
    keeps its own clear row below it. On mobile (≤1023px) and under
    prefers-reduced-motion the pin is off: all reasons stack, fully
    visible, no JS needed. Visibility never depends on JS — a slide
    without .is-active is only hidden on desktop with JS running.
--}}
@php
    use App\Models\Media;
    use App\Support\Blocks\Types\ReasonsBlock;

    // CMS config first; a block with no reasons configured (e.g. a
    // row seeded before the repeater existed) renders the three
    // placeholder defaults, so the section never renders empty.
    $configured = array_values(array_filter(
        (array) ($config['reasons'] ?? []),
        fn ($reason) => is_array($reason)
            && trim((string) ($reason['title'] ?? '')) !== ''
            && trim((string) ($reason['description'] ?? '')) !== '',
    ));

    $reasons = $configured !== [] ? $configured : ReasonsBlock::defaultReasons();
    $count = count($reasons);

    // Bundled photographs, cycled when a reason has no photo picked
    // and no Media Library image titled "Reasons — {title}".
    $fallbacks = [
        ['path' => 'images/reasons-location.jpg', 'width' => 883, 'height' => 1157, 'alt' => 'Borak Mehnur — Banani, Dhaka'],
        ['path' => 'images/reasons-built.jpg', 'width' => 1176, 'height' => 1600, 'alt' => 'Landscaped terraces and natural materials'],
        ['path' => 'images/reasons-boutique.jpg', 'width' => 1600, 'height' => 1600, 'alt' => 'A Borak address in Dhaka'],
    ];

    $numberWords = [1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE', 6 => 'SIX'];
    $numberWord = $numberWords[$count] ?? (string) $count;
    $badgeNoun = $count === 1 ? 'REASON' : 'REASONS';
    $badgeText = $numberWord.' '.$badgeNoun.' TO CHOOSE BORAK • '.$numberWord.' '.$badgeNoun.' TO CHOOSE BORAK • ';

    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

    if ($eyebrow === '') {
        // The count-derived eyebrow keeps the original sentence case.
        $eyebrow = $count === 1 ? 'One reason to choose Borak' : ucfirst(strtolower($numberWord)).' reasons to choose Borak';
    }

    foreach ($reasons as $index => $reason) {
        $title = trim((string) $reason['title']);
        $words = array_values(array_filter(explode(' ', $title), fn ($word) => $word !== ''));
        $half = (int) ceil(count($words) / 2);
        $lines = array_values(array_filter([
            implode(' ', array_slice($words, 0, $half)),
            implode(' ', array_slice($words, $half)),
        ], fn ($line) => $line !== ''));

        $media = null;
        $photoId = $reason['photo_media_id'] ?? null;

        if ($photoId !== null) {
            $picked = Media::query()->whereKey((int) $photoId)->first();
            $media = $picked instanceof Media && $picked->isImage() ? $picked : null;
        }

        if ($media === null) {
            $media = Media::query()
                ->where('title', 'Reasons — '.$title)
                ->where('category', Media::CATEGORY_IMAGE)
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->first();
        }

        $fallback = $fallbacks[$index % count($fallbacks)];

        $reasons[$index]['lines'] = $lines;
        $reasons[$index]['media'] = $media;
        $reasons[$index]['fallback'] = $fallback;
    }
@endphp

<section id="reasons-{{ $block->uuid }}" class="reasons-era bg-era-cream text-ink" style="--reasons-n: {{ $count }}" data-reasons data-arch data-pinned-progress data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="reasons-era__sticky">
        <div class="site-container flex h-full flex-col justify-center pt-16 pb-40 md:pt-24 md:pb-40">
            <p class="u-eyebrow text-center" data-reveal>{{ $eyebrow }}</p>

            <div class="reasons-era__stage relative mt-8 grow">
                @foreach ($reasons as $index => $reason)
                    <article
                        class="reasons-era__slide{{ $index === 0 ? ' is-active' : '' }}"
                        data-reasons-slide="{{ $index }}"
                        aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                    >
                        <div class="flex h-full min-h-0 flex-col items-center justify-center text-center">
                            @if (trim((string) ($reason['label'] ?? '')) !== '')
                                <p class="reasons-era__label mb-4 text-sm font-semibold tracking-[0.14em] text-brand-500 uppercase">{{ $reason['label'] }}</p>
                            @endif
                            <h2 class="reasons-era__title font-serif text-display font-normal text-balance uppercase text-ink">
                                @foreach ($reason['lines'] as $lineIndex => $line)
                                    <span class="block">@foreach (explode(' ', $line) as $wordIndex => $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ ($lineIndex * 90) + ($wordIndex * 90) }}ms">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span>
                                @endforeach
                            </h2>
                            <div class="reasons-era__media mt-6 aspect-[16/9] min-h-0 w-full max-w-5xl overflow-hidden bg-surface-subtle lg:mt-8 lg:max-h-[38vh] lg:flex-1 lg:aspect-auto">
                                @if ($reason['media'] !== null)
                                    <x-ui.image :media="$reason['media']" alt="{{ $reason['fallback']['alt'] }}" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 80vw" class="h-full w-full object-cover" />
                                @else
                                    <img src="{{ asset($reason['fallback']['path']) }}" width="{{ $reason['fallback']['width'] }}" height="{{ $reason['fallback']['height'] }}" alt="{{ $reason['fallback']['alt'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <p class="reasons-era__desc mx-auto mt-6 max-w-2xl text-center text-lede leading-relaxed text-muted">{{ $reason['description'] }}</p>
                            @if (trim((string) ($reason['caption'] ?? '')) !== '')
                                <p class="reasons-era__cap mt-4 text-sm font-semibold tracking-[0.14em] text-ink uppercase">{{ $reason['caption'] }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8 flex items-center gap-4" data-reasons-nav>
                <p class="font-serif text-lg whitespace-nowrap text-ink" aria-live="polite"><span class="reasons-era__index" data-reasons-index>01</span><span class="text-muted"> / {{ str_pad((string) $count, 2, '0', STR_PAD_LEFT) }}</span></p>
                <div class="relative h-px flex-1 bg-ink/20" aria-hidden="true">
                    <span class="reasons-era__progress-fill" data-reasons-progress></span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        aria-label="Previous reason"
                        class="reasons-era__arrow"
                        data-reasons-prev
                        disabled
                    >
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                    <button
                        type="button"
                        aria-label="Next reason"
                        class="reasons-era__arrow"
                        data-reasons-next
                    >
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m6 3 5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Rotating badge: out of the pager flow (it made the pager
            row 112px tall and stole the slide's room). Absolute at
            the sticky stage's left edge, vertically centred, xl and
            up only — the centred content (max-w-5xl) leaves a clear
            margin there, so it can never cover text. --}}
        <div class="reasons-era__badge absolute top-1/2 left-6 hidden -translate-y-1/2 xl:block" aria-hidden="true">
            <svg width="88" height="88" viewBox="0 0 120 120" fill="none" role="presentation">
                <defs>
                    <path id="reasons-badge-circle-{{ $block->uuid }}" d="M60,60 m-46,0 a46,46 0 1,1 92,0 a46,46 0 1,1 -92,0" />
                </defs>
                <g class="reasons-era__badge-text">
                    <text fill="var(--color-ink)" font-size="10.5" letter-spacing="1">
                        <textPath href="#reasons-badge-circle-{{ $block->uuid }}">{{ $badgeText }}</textPath>
                    </text>
                </g>
                <text x="60" y="72" text-anchor="middle" fill="var(--color-ink)" font-size="34" font-family="serif">B</text>
            </svg>
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('reasons-{{ $block->uuid }}');
            if (!section) { return; }

            var slides = Array.prototype.slice.call(section.querySelectorAll('[data-reasons-slide]'));
            var prevBtn = section.querySelector('[data-reasons-prev]');
            var nextBtn = section.querySelector('[data-reasons-next]');
            var progressFill = section.querySelector('[data-reasons-progress]');
            var indexLabel = section.querySelector('[data-reasons-index]');
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var desktop = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile and reduced motion: the CSS stacks all reasons,
            // fully visible — nothing to swap.
            if (reducedMotion || !desktop) { return; }

            // The pinned layout only applies with JS running: without
            // it the slides stay stacked and readable.
            section.classList.add('reasons-era--js');

            var active = 0;

            function render(index) {
                slides.forEach(function (slide, i) {
                    slide.classList.toggle('is-active', i === index);
                    slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
                });
                if (progressFill) {
                    progressFill.style.width = ((index + 1) / slides.length * 100) + '%';
                }
                if (prevBtn) { prevBtn.disabled = index === 0; }
                if (nextBtn) { nextBtn.disabled = index === slides.length - 1; }
                if (indexLabel) {
                    indexLabel.textContent = ('0' + (index + 1)).slice(-2);
                }
            }

            function show(index) {
                index = Math.min(slides.length - 1, Math.max(0, index));
                if (index === active) { return; }
                active = index;
                render(index);
            }

            function goTo(index) {
                index = Math.min(slides.length - 1, Math.max(0, index));
                var total = section.getBoundingClientRect().height - window.innerHeight;
                var target = section.getBoundingClientRect().top + window.scrollY + (total * (index + 0.5)) / slides.length;
                window.scrollTo({ top: target, behavior: reducedMotion ? 'auto' : 'smooth' });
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
            render(0);
            update();

            if (prevBtn) {
                prevBtn.addEventListener('click', function () { goTo(active - 1); });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function () { goTo(active + 1); });
            }
        })();
    </script>
</section>
