{{--
    Featured Projects — homepage project showcase.

    A single-row showcase in the manner of the benchmark developers
    (Concord, Navana): portrait, photograph-led cards in one row that
    starts at the container edge and bleeds to the right edge of the
    screen, on desktop and mobile alike. The row scrolls with snap,
    arrow buttons and swipe; when more projects are featured than fit,
    it advances slowly on its own — pausing on hover or touch, stopping
    for good once the visitor scrolls it themselves, and never moving
    for visitors who prefer reduced motion. Projects come from the block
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
        <div class="site-container pt-16 md:pt-24">
            @if ($eyebrow !== '' || $heading !== '' || $showViewAll || $showArrows)
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6" data-reveal>
                    <div class="max-w-xl">
                        @if ($eyebrow !== '')
                            <p class="u-eyebrow">{{ $eyebrow }}</p>
                        @endif
                        @if ($heading !== '')
                            <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink">{{ $heading }}</h2>
                        @endif
                    </div>

                    <div class="flex items-center gap-2.5">
                        @if ($showViewAll)
                            <a href="{{ $config['view_all_url'] }}" class="link-line mr-2 text-sm font-medium text-accent">{{ $viewAllLabel }}</a>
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
        </div>

        <div
            id="featured-track-{{ $block->uuid }}"
            class="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-16 [-ms-overflow-style:none] [scrollbar-width:none] md:pb-24 [&::-webkit-scrollbar]:hidden"
            style="padding-left: max(1.5rem, calc((100% - 80rem) / 2 + 1.5rem)); padding-right: 1.5rem"
        >
            @foreach ($projects as $project)
                <div
                    class="w-[78%] flex-none snap-start sm:w-[46%] lg:w-[31.5%] xl:w-[23.6%]"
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

        <script>
            (function () {
                var uuid = @json($block->uuid);
                var track = document.getElementById('featured-track-' + uuid);
                if (!track) { return; }

                var prev = document.querySelector('[data-showcase-prev="' + uuid + '"]');
                var next = document.querySelector('[data-showcase-next="' + uuid + '"]');
                var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function stepSize() {
                    var card = track.querySelector(':scope > div');
                    return card ? card.getBoundingClientRect().width + 20 : track.clientWidth;
                }

                function isScrollable() {
                    return track.scrollWidth > track.clientWidth + 4;
                }

                function atEnd() {
                    return track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
                }

                function paintArrows() {
                    if (prev) { prev.disabled = !(track.scrollLeft > 4); }
                    if (next) { next.disabled = atEnd(); }
                }

                if (prev) {
                    prev.addEventListener('click', function () {
                        track.scrollBy({ left: -stepSize(), behavior: 'smooth' });
                    });
                }
                if (next) {
                    next.addEventListener('click', function () {
                        track.scrollBy({ left: stepSize(), behavior: 'smooth' });
                    });
                }
                track.addEventListener('scroll', paintArrows, { passive: true });
                window.addEventListener('resize', paintArrows);
                paintArrows();

                // Slow autoplay: advance one card at a time, wrap at the end.
                // Pauses while the visitor hovers or focuses the section, and
                // stops permanently once they scroll the row themselves.
                if (reducedMotion) { return; }

                var timer = null;
                var hovering = false;
                var userStopped = false;

                function start() {
                    if (timer !== null || userStopped || !isScrollable()) { return; }
                    timer = window.setInterval(function () {
                        if (hovering || document.hidden) { return; }
                        if (atEnd()) {
                            track.scrollTo({ left: 0, behavior: 'smooth' });
                        } else {
                            track.scrollBy({ left: stepSize(), behavior: 'smooth' });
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

                track.addEventListener('pointerdown', function () { userStopped = true; stop(); });
                track.addEventListener('wheel', function () { userStopped = true; stop(); }, { passive: true });

                if ('IntersectionObserver' in window) {
                    var observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) { start(); } else { stop(); }
                        });
                    }, { threshold: 0.2 });
                    observer.observe(track);
                } else {
                    start();
                }
            })();
        </script>
    </section>
@endif
