{{--
    Featured Projects — homepage project showcase.

    A single-row showcase in the manner of the benchmark developers
    (Concord, Navana): portrait, photograph-led cards in one row inside
    the site container, on desktop and mobile alike. It is a true
    carousel, not a scrollable strip: a clipped viewport, and the track
    glides sideways under it by arrow buttons, drag and swipe; when more
    projects are featured than fit, it advances slowly on its own —
    pausing on hover or touch, stopping for good once the visitor moves
    it themselves, and never moving for visitors who prefer reduced
    motion. Projects come from the block
    config: "featured" mode lists published projects flagged featured in
    the admin; "manual" mode lists the editor's picks. Renders nothing
    when no project matches.
--}}
@php
    use App\Models\Project;
    use App\Support\Blocks\Types\ProjectGridBlock;

    $limit = max(1, min(12, (int) ($config['limit'] ?? 6)));
    $source = ($config['source'] ?? ProjectGridBlock::SOURCE_MANUAL) === ProjectGridBlock::SOURCE_FEATURED
        ? ProjectGridBlock::SOURCE_FEATURED
        : ProjectGridBlock::SOURCE_MANUAL;

    if ($source === ProjectGridBlock::SOURCE_FEATURED) {
        $projects = Project::query()
            ->published()
            ->featured()
            ->ordered()
            ->with(['category', 'coverReference.media'])
            ->take($limit)
            ->get();
    } else {
        $ids = array_values(array_unique(array_map('intval', (array) ($config['project_ids'] ?? []))));

        $byId = Project::query()
            ->published()
            ->whereIn('id', $ids)
            ->with(['category', 'coverReference.media'])
            ->get()
            ->keyBy('id');

        $projects = collect($ids)
            ->map(fn (int $id) => $byId->get($id))
            ->filter()
            ->take($limit)
            ->values();
    }

    $showExcerpt = (bool) ($config['show_excerpt'] ?? true);
    $eyebrow = trim((string) ($config['eyebrow'] ?? ''));
    $heading = trim((string) ($config['heading'] ?? ''));
    $showViewAll = (bool) ($config['show_view_all'] ?? true) && filled($config['view_all_url'] ?? null);
    $viewAllLabel = filled($config['view_all_label'] ?? null) ? (string) $config['view_all_label'] : 'View all projects';
    $showArrows = $projects->count() > 1;
@endphp

@if ($projects->isNotEmpty())
    <section class="border-t border-line bg-surface text-ink" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            @if ($eyebrow !== '' || $heading !== '' || $showViewAll || $showArrows)
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6" data-reveal>
                    <div class="max-w-xl">
                        @if ($eyebrow !== '')
                            <p class="u-eyebrow">{{ $eyebrow }}</p>
                        @endif
                        @if ($heading !== '')
                            <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">{{ $heading }}</h2>
                        @endif
                    </div>

                    <div class="flex items-center gap-2.5 max-lg:w-full max-lg:justify-between">
                        @if ($showViewAll)
                            <a href="{{ $config['view_all_url'] }}" class="link-line text-sm font-medium text-accent lg:mr-2">{{ $viewAllLabel }}</a>
                        @endif

                        @if ($showArrows)
                            <button
                                type="button"
                                data-showcase-prev="{{ $block->uuid }}"
                                class="grid h-11 w-11 place-items-center border border-line bg-surface text-ink transition-colors hover:border-brand-500 hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:pointer-events-none disabled:opacity-35"
                                aria-label="Previous projects"
                            >
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 12h-15m0 0 6-6m-6 6 6 6"/></svg>
                            </button>
                            <button
                                type="button"
                                data-showcase-next="{{ $block->uuid }}"
                                class="grid h-11 w-11 place-items-center border border-line bg-surface text-ink transition-colors hover:border-brand-500 hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:pointer-events-none disabled:opacity-35"
                                aria-label="Next projects"
                            >
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12h15m0 0-6-6m6 6-6 6"/></svg>
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            <div class="mt-10 cursor-grab overflow-hidden select-none [touch-action:pan-y] active:cursor-grabbing" id="featured-viewport-{{ $block->uuid }}">
                <div
                    id="featured-track-{{ $block->uuid }}"
                    class="flex gap-5 transition-transform duration-700 will-change-transform [transition-timing-function:cubic-bezier(0.16,1,0.3,1)]"
                >
                    @foreach ($projects as $project)
                        <div
                            class="w-[78%] flex-none sm:w-[46%] lg:w-[31.8%]"
                            data-reveal
                            @if (! $loop->first) style="transition-delay: {{ min($loop->index, 5) * 70 }}ms" @endif
                        >
                            @include('projects.partials.showcase-card', [
                                'project' => $project,
                                'showExcerpt' => $showExcerpt,
                            ])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <script>
            (function () {
                var uuid = @json($block->uuid);
                var track = document.getElementById('featured-track-' + uuid);
                var viewport = document.getElementById('featured-viewport-' + uuid);
                if (!track || !viewport) { return; }

                var prev = document.querySelector('[data-showcase-prev="' + uuid + '"]');
                var next = document.querySelector('[data-showcase-next="' + uuid + '"]');
                var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                var offset = 0;

                function stepSize() {
                    var card = track.querySelector(':scope > div');
                    return card ? card.getBoundingClientRect().width + 20 : viewport.clientWidth;
                }

                function maxOffset() {
                    return Math.max(0, track.scrollWidth - viewport.clientWidth);
                }

                function atEnd() {
                    return offset > maxOffset() - 5;
                }

                function paintArrows() {
                    if (prev) { prev.disabled = !(offset > 0); }
                    if (next) { next.disabled = atEnd(); }
                }

                function apply() {
                    offset = Math.min(Math.max(offset, 0), maxOffset());
                    track.style.transform = 'translateX(' + (-offset) + 'px)';
                    paintArrows();
                }

                function go(delta) {
                    offset += delta * stepSize();
                    apply();
                }

                if (prev) {
                    prev.addEventListener('click', function () { go(-1); });
                }
                if (next) {
                    next.addEventListener('click', function () { go(1); });
                }
                window.addEventListener('resize', apply);
                apply();

                // Slow autoplay: advance one card at a time, wrap at the end.
                // Pauses while the visitor hovers or focuses the section, and
                // stops permanently once they move the carousel themselves.
                if (reducedMotion) { return; }

                var timer = null;
                var hovering = false;
                var userStopped = false;

                function start() {
                    if (timer !== null || userStopped || !(maxOffset() > 4)) { return; }
                    timer = window.setInterval(function () {
                        if (hovering || document.hidden) { return; }
                        if (atEnd()) {
                            offset = 0;
                            apply();
                        } else {
                            go(1);
                        }
                    }, 6000);
                }

                function stop() {
                    if (timer !== null) {
                        window.clearInterval(timer);
                        timer = null;
                    }
                }

                var section = track.closest('section');
                if (section) {
                    section.addEventListener('pointerenter', function () { hovering = true; });
                    section.addEventListener('pointerleave', function () { hovering = false; });
                    section.addEventListener('focusin', function () { hovering = true; });
                    section.addEventListener('focusout', function () { hovering = false; });
                }

                // Dragging: press and pull, mouse or touch. The track
                // follows the pointer with its glide switched off, then
                // settles on the nearest card when released. A real drag
                // swallows the click that follows it, so a pull never
                // opens a project by accident.
                var dragX = null;
                var dragStartOffset = 0;
                var dragMoved = false;
                var suppressClick = false;

                viewport.addEventListener('pointerdown', function (event) {
                    userStopped = true;
                    stop();
                    dragX = event.clientX;
                    dragStartOffset = offset;
                    dragMoved = false;
                    track.style.transition = 'none';
                });

                window.addEventListener('pointermove', function (event) {
                    if (dragX === null) { return; }
                    var delta = dragX - event.clientX;
                    if (Math.abs(delta) > 6) { dragMoved = true; }
                    offset = Math.min(Math.max(dragStartOffset + delta, 0), maxOffset());
                    track.style.transform = 'translateX(' + (-offset) + 'px)';
                    paintArrows();
                }, { passive: true });

                function endDrag() {
                    if (dragX === null) { return; }
                    dragX = null;
                    track.style.transition = '';
                    if (dragMoved) {
                        suppressClick = true;
                        offset = Math.round(offset / stepSize()) * stepSize();
                    }
                    apply();
                }

                window.addEventListener('pointerup', endDrag);
                window.addEventListener('pointercancel', endDrag);
                viewport.addEventListener('dragstart', function (event) { event.preventDefault(); });
                viewport.addEventListener('click', function (event) {
                    if (suppressClick) {
                        event.preventDefault();
                        suppressClick = false;
                    }
                }, true);

                if ('IntersectionObserver' in window) {
                    var observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) { start(); } else { stop(); }
                        });
                    }, { threshold: 0.2 });
                    observer.observe(viewport);
                } else {
                    start();
                }
            })();
        </script>
    </section>
@endif
