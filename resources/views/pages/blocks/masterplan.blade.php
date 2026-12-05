{{--
    Master Plan — ERA draggable aerial (Phase 4).

    A Dhaka aerial photograph you can drag sideways, with three
    slow cloud marquee layers drifting above it. The caption lines
    are the reference template's — "Banani, Gulshan & Baridhara /
    Dhaka / Bangladesh" — and state no facts.

    Photograph: Media Library image titled "Master Plan — Dhaka
    Aerial", else the bundled Dhaka aerial photograph, which is a
    PLACEHOLDER until Borak supplies its own aerial.

    Motion: pointer drag (translate3d, clamped) plus a small scroll
    parallax on the image. The cloud marquees are pure CSS. Under
    prefers-reduced-motion the marquees and the parallax stop; the
    drag stays (it is user-initiated) and the photograph is fully
    visible without JS.
--}}
@php
    use App\Models\Media;

    $aerialMedia = Media::query()
        ->where('title', 'Master Plan — Dhaka Aerial')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();
@endphp

<section id="masterplan-{{ $block->uuid }}" class="masterplan-era overflow-hidden bg-era-sky pb-40 text-ink md:pb-48" data-masterplan data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="masterplan-era__clouds" aria-hidden="true">
        @foreach ([3, 11, 27] as $layer => $seed)
            <div class="masterplan-era__marquee masterplan-era__marquee--{{ $layer + 1 }}">
                @for ($i = 0; $i < 2; $i++)
                    <div class="masterplan-era__marquee-list">
                        <svg viewBox="0 0 1600 400" preserveAspectRatio="none" aria-hidden="true">
                            <defs>
                                <filter id="masterplan-cloud-{{ $seed }}-{{ $block->uuid }}" x="0" y="0" width="100%" height="100%" colorInterpolationFilters="sRGB">
                                    <feTurbulence type="fractalNoise" baseFrequency="0.0045 0.012" numOctaves="5" seed="{{ $seed }}" result="n" />
                                    <feColorMatrix in="n" type="matrix" values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  -2.9 0 0 0 1.25" />
                                </filter>
                            </defs>
                            <rect width="1600" height="400" filter="url(#masterplan-cloud-{{ $seed }}-{{ $block->uuid }})" />
                        </svg>
                    </div>
                @endfor
            </div>
        @endforeach
    </div>

    <div class="site-container masterplan-era__desc">
        <div class="masterplan-era__desc-c">
            <span class="h-16 w-px shrink-0 bg-ink/20" aria-hidden="true"></span>
            <div>
                <p class="u-eyebrow" data-reveal>Banani, Gulshan &amp; Baridhara</p>
                <p class="mt-4 text-lede leading-relaxed" data-reveal>Dhaka</p>
                <p class="mt-2 text-lede leading-relaxed" data-reveal>Bangladesh</p>
            </div>
        </div>
    </div>

    <div class="masterplan-era__drag" data-masterplan-drag>
        @if ($aerialMedia !== null)
            <x-ui.image :media="$aerialMedia" alt="Aerial view of Dhaka, Bangladesh" loading="lazy" decoding="async" sizes="170vw" draggable="false" data-masterplan-img />
        @else
            <img src="{{ asset('images/masterplan-dhaka-aerial.jpg') }}" width="1920" height="1059" alt="Aerial view of Dhaka, Bangladesh" loading="lazy" decoding="async" draggable="false" data-masterplan-img>
        @endif
        <div class="masterplan-era__hint"><span>Drag to see more</span></div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('masterplan-{{ $block->uuid }}');
            if (!section) { return; }

            var wrap = section.querySelector('[data-masterplan-drag]');
            var img = section.querySelector('[data-masterplan-img]');
            if (!wrap || !img) { return; }

            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var dragging = false;
            var state = { startX: 0, start: 0, pos: 0, max: 0, y: 0 };

            function apply() {
                img.style.transform = 'translate3d(' + state.pos.toFixed(2) + 'px,' + state.y.toFixed(2) + 'px,0)';
            }

            function measure() {
                state.max = Math.max(0, img.offsetWidth - window.innerWidth);
                state.pos = Math.min(0, Math.max(-state.max, state.pos));
                apply();
            }

            measure();
            window.addEventListener('resize', measure);

            // Scroll parallax on the aerial (desktop, motion allowed).
            if (!reducedMotion) {
                var ticking = false;

                var update = function () {
                    ticking = false;
                    var r = wrap.getBoundingClientRect();
                    if (r.bottom < -300 || r.top > window.innerHeight + 300) { return; }
                    state.y = -((r.top + r.height / 2 - window.innerHeight / 2) * 0.06);
                    apply();
                };

                var schedule = function () {
                    if (!ticking) {
                        ticking = true;
                        requestAnimationFrame(update);
                    }
                };

                window.addEventListener('scroll', schedule, { passive: true });
                update();
            }

            wrap.addEventListener('pointerdown', function (event) {
                wrap.setPointerCapture(event.pointerId);
                state.startX = event.clientX;
                state.start = state.pos;
                dragging = true;
                wrap.classList.add('is-dragging');
            });

            wrap.addEventListener('pointermove', function (event) {
                if (!dragging) { return; }
                state.pos = Math.min(0, Math.max(-state.max, state.start + (event.clientX - state.startX)));
                apply();
            });

            var stop = function () {
                dragging = false;
                wrap.classList.remove('is-dragging');
            };

            wrap.addEventListener('pointerup', stop);
            wrap.addEventListener('pointercancel', stop);
        })();
    </script>
</section>
