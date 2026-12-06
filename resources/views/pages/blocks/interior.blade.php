{{--
    Interior — ERA drag gallery (Phase 4).

    "The space to Live in": a parallax photograph pair followed by
    a draggable gallery strip with prev/next pager.

    Photographs: Media Library images titled "Interior — Living
    1/2/3" and "Interior — Kitchen 1/2", else the bundled interior
    photographs, which are PLACEHOLDERS until Borak supplies its
    own interior photography. The paragraph copy is the reference
    template's wording (double-height entry, reception lobby,
    building-code compliance, insulation, utility supplies) —
    PLACEHOLDER until HASAN approves Borak's own wording.

    Motion: the pair parallaxes on desktop ([data-parallax],
    handled by app.js); the gallery drags with pointer events and
    snaps to the nearest photograph on release. Under
    prefers-reduced-motion the parallax stops; the drag stays (it
    is user-initiated) and every photograph remains visible by
    scrolling the strip.
--}}
@php
    use App\Models\Media;

    $mediaByTitle = function (string $title): ?Media {
        return Media::query()
            ->where('title', $title)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    };

    $left = $mediaByTitle('Interior — Living 1');
    $right = $mediaByTitle('Interior — Living 2');

    $gallery = [
        ['media' => $mediaByTitle('Interior — Living 3'), 'fallback' => 'images/interior-living-3.jpg', 'width' => 1920, 'height' => 1281, 'alt' => 'Living room interior', 'w' => '58vw'],
        ['media' => $mediaByTitle('Interior — Kitchen 1'), 'fallback' => 'images/interior-kitchen-1.jpg', 'width' => 1920, 'height' => 1281, 'alt' => 'Kitchen interior', 'w' => '40vw'],
        ['media' => $mediaByTitle('Interior — Kitchen 2'), 'fallback' => 'images/interior-kitchen-2.jpg', 'width' => 1920, 'height' => 1280, 'alt' => 'Kitchen interior', 'w' => '48vw'],
        ['media' => $mediaByTitle('Interior — Living 2'), 'fallback' => 'images/interior-living-2.jpg', 'width' => 1920, 'height' => 1281, 'alt' => 'Living room interior', 'w' => '44vw'],
    ];
@endphp

<section id="interior-{{ $block->uuid }}" class="interior-era bg-era-cream text-ink" data-interior data-arch data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container">
        <div class="interior-era__title">
            <h2 class="font-serif text-display font-normal leading-[0.86] text-ink" data-word-reveal aria-label="The space to live in">
                <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 0ms">The</span></span></span>
                <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 120ms">space</span></span></span>
                <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 240ms">to</span></span></span>
            </h2>
            <p class="interior-era__accent font-script text-brand" data-reveal>Live in</p>
        </div>

        <div class="interior-era__imgs">
            <div class="interior-era__l overflow-hidden bg-surface-subtle" data-reveal>
                @if ($left !== null)
                    <x-ui.image :media="$left" alt="Living room interior" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 40vw" data-parallax="0.09" />
                @else
                    <img src="{{ asset('images/interior-living-1.jpg') }}" width="1920" height="1281" alt="Living room interior" loading="lazy" decoding="async" class="h-full w-full object-cover" data-parallax="0.09">
                @endif
            </div>
            <div class="interior-era__r">
                <div class="interior-era__r-img overflow-hidden bg-surface-subtle" data-reveal>
                    @if ($right !== null)
                        <x-ui.image :media="$right" alt="Apartment interior" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 50vw" data-parallax="-0.09" />
                    @else
                        <img src="{{ asset('images/interior-living-2.jpg') }}" width="1920" height="1281" alt="Apartment interior" loading="lazy" decoding="async" class="h-full w-full object-cover" data-parallax="-0.09">
                    @endif
                </div>
                <p class="max-w-md leading-relaxed text-muted" data-reveal>Double-height podium grand entry. Lavish reception lobby. Super structure that complies with the Bangladesh National Building Code. High thermal and sound insulation. Uninterrupted utility supplies.</p>
            </div>
        </div>
    </div>

    <div class="interior-era__gallery">
        <div class="interior-era__track" data-interior-track>
            @foreach ($gallery as $item)
                <div class="interior-era__item" style="width: {{ $item['w'] }}">
                    @if ($item['media'] !== null)
                        <x-ui.image :media="$item['media']" alt="{{ $item['alt'] }}" loading="lazy" decoding="async" sizes="(max-width: 1024px) 78vw, {{ $item['w'] }}" />
                    @else
                        <img src="{{ asset($item['fallback']) }}" width="{{ $item['width'] }}" height="{{ $item['height'] }}" alt="{{ $item['alt'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover" draggable="false">
                    @endif
                </div>
            @endforeach
        </div>
        <div class="site-container interior-era__pager">
            <p class="font-serif text-lg text-ink" aria-live="polite"><span data-interior-index>01</span><span class="text-muted"> / 0{{ count($gallery) }}</span></p>
            <div class="interior-era__pager-btns">
                <button type="button" class="interior-era__pager-btn" data-interior-prev aria-label="Previous photograph">←</button>
                <button type="button" class="interior-era__pager-btn" data-interior-next aria-label="Next photograph">→</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('interior-{{ $block->uuid }}');
            if (!section) { return; }

            var track = section.querySelector('[data-interior-track]');
            var indexLabel = section.querySelector('[data-interior-index]');
            var prevBtn = section.querySelector('[data-interior-prev]');
            var nextBtn = section.querySelector('[data-interior-next]');
            if (!track) { return; }

            var items = Array.prototype.slice.call(track.children);
            var n = items.length;
            var idx = 0;
            var dragging = false;
            var state = { startX: 0, start: 0, pos: 0, max: 0 };

            function offsetOf(i) {
                var child = items[i];
                return child ? child.offsetLeft : 0;
            }

            function apply(animated) {
                track.style.transition = animated ? 'transform 1s cubic-bezier(.16,1,.3,1)' : 'none';
                track.style.transform = 'translate3d(' + state.pos + 'px,0,0)';
            }

            function go(i) {
                idx = Math.min(n - 1, Math.max(0, i));
                state.pos = -offsetOf(idx);
                apply(true);
                if (indexLabel) {
                    indexLabel.textContent = '0' + (idx + 1);
                }
            }

            function measure() {
                state.max = Math.max(0, track.scrollWidth - window.innerWidth);
                state.pos = -offsetOf(idx);
                apply(false);
            }

            measure();
            window.addEventListener('resize', measure);

            track.addEventListener('pointerdown', function (event) {
                track.setPointerCapture(event.pointerId);
                state.startX = event.clientX;
                state.start = state.pos;
                dragging = true;
                track.classList.add('is-dragging');
                apply(false);
            });

            track.addEventListener('pointermove', function (event) {
                if (!dragging) { return; }
                state.pos = Math.min(0, Math.max(-state.max, state.start + (event.clientX - state.startX)));
                apply(false);
            });

            var stop = function () {
                if (!dragging) { return; }
                dragging = false;
                track.classList.remove('is-dragging');
                var best = 0;
                var bestDistance = Infinity;
                for (var i = 0; i < n; i++) {
                    var distance = Math.abs(-offsetOf(i) - state.pos);
                    if (distance < bestDistance) {
                        bestDistance = distance;
                        best = i;
                    }
                }
                go(best);
            };

            track.addEventListener('pointerup', stop);
            track.addEventListener('pointercancel', stop);

            if (prevBtn) {
                prevBtn.addEventListener('click', function () { go(idx - 1); });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function () { go(idx + 1); });
            }
        })();
    </script>
</section>
