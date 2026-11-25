@php
    use App\Domain\Projects\Services\ConstructionProgressCalculator;
    use App\Enums\ProjectStatus;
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

    $statuses = $projects
        ->map(fn (Project $project) => $project->project_status)
        ->unique()
        ->values();
    $showFilters = (bool) ($config['show_filters'] ?? true) && $statuses->count() > 1;

    $progressCalculator = app(ConstructionProgressCalculator::class);
    $progressFor = function (Project $project) use ($progressCalculator): ?int {
        if ($project->project_status !== ProjectStatus::Ongoing) {
            return null;
        }

        return $progressCalculator->resolve($project)?->overallPercentage;
    };

    $spanFor = function (int $index, int $total): string {
        if ($total === 1) {
            return 'lg:col-span-12 lg:h-[30rem]';
        }

        if ($index === 0) {
            return 'lg:col-span-7 lg:h-[30rem]';
        }

        if ($index === 1) {
            return 'lg:col-span-5 lg:h-[30rem]';
        }

        if ($total === 4 && $index >= 2) {
            return 'lg:col-span-6 lg:h-[24rem]';
        }

        return 'lg:col-span-4 lg:h-[24rem]';
    };
@endphp

@if ($projects->isNotEmpty())
    <section class="bg-surface-dark text-on-dark" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            @if ($eyebrow !== '' || $heading !== '' || $showFilters || $showViewAll)
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6" data-reveal>
                    <div class="max-w-xl">
                        @if ($eyebrow !== '')
                            <p class="u-eyebrow--on-dark u-eyebrow">{{ $eyebrow }}</p>
                        @endif
                        @if ($heading !== '')
                            <h2 class="mt-4 font-serif text-display font-normal text-balance text-on-dark">{{ $heading }}</h2>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($showFilters)
                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter projects by status">
                                <button
                                    type="button"
                                    class="featured-filter-chip border border-brass-300 bg-brass-500 px-3.5 py-2 text-[11px] font-semibold tracking-[0.14em] text-white uppercase transition-colors"
                                    data-featured-filter="all"
                                    data-block-ref="{{ $block->uuid }}"
                                    aria-pressed="true"
                                >All</button>
                                @foreach ($statuses as $status)
                                    <button
                                        type="button"
                                        class="featured-filter-chip border border-on-dark/25 px-3.5 py-2 text-[11px] font-semibold tracking-[0.14em] text-on-dark/75 uppercase transition-colors hover:border-brass-300 hover:text-on-dark"
                                        data-featured-filter="{{ $status->value }}"
                                        data-block-ref="{{ $block->uuid }}"
                                        aria-pressed="false"
                                    >{{ $status->label() }}</button>
                                @endforeach
                            </div>
                        @endif

                        @if ($showViewAll)
                            <a href="{{ $config['view_all_url'] }}" class="link-line ml-2 text-sm font-medium text-on-dark">{{ $viewAllLabel }}</a>
                        @endif
                    </div>
                </div>
            @endif

            <div
                id="featured-track-{{ $block->uuid }}"
                class="mt-10 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 lg:grid lg:snap-none lg:grid-cols-12 lg:overflow-visible lg:pb-0"
            >
                @foreach ($projects as $project)
                    <div
                        class="h-[24rem] w-[84%] shrink-0 snap-start sm:w-[55%] lg:w-auto {{ $spanFor($loop->index, $projects->count()) }}"
                        data-featured-card
                        data-status="{{ $project->project_status->value }}"
                    >
                        @include('projects.partials.featured-card', [
                            'project' => $project,
                            'showExcerpt' => $showExcerpt,
                            'progressPercentage' => $progressFor($project),
                        ])
                    </div>
                @endforeach
            </div>

            <div class="mt-5 h-[2px] w-full rounded-full bg-white/15 lg:hidden" aria-hidden="true">
                <div id="featured-progress-{{ $block->uuid }}" class="h-full rounded-full bg-brass-300 transition-[width] duration-150" style="width: 20%"></div>
            </div>
        </div>

        <script>
            (function () {
                var uuid = @json($block->uuid);
                var track = document.getElementById('featured-track-' + uuid);
                var progress = document.getElementById('featured-progress-' + uuid);
                var chips = document.querySelectorAll('[data-featured-filter][data-block-ref="' + uuid + '"]');

                if (track && progress) {
                    var updateProgress = function () {
                        var max = track.scrollWidth - track.clientWidth;
                        var ratio = max > 0 ? track.scrollLeft / max : 1;
                        progress.style.width = (20 + ratio * 80) + '%';
                    };
                    track.addEventListener('scroll', updateProgress, { passive: true });
                    updateProgress();
                }

                chips.forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        var filter = chip.getAttribute('data-featured-filter');

                        chips.forEach(function (other) {
                            var isActive = other === chip;
                            other.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                            other.classList.toggle('border-brass-300', isActive);
                            other.classList.toggle('bg-brass-500', isActive);
                            other.classList.toggle('text-white', isActive);
                            other.classList.toggle('border-on-dark/25', !isActive);
                            other.classList.toggle('text-on-dark/75', !isActive);
                        });

                        if (track) {
                            track.querySelectorAll('[data-featured-card]').forEach(function (card) {
                                var visible = filter === 'all' || card.getAttribute('data-status') === filter;
                                card.classList.toggle('hidden', !visible);
                            });
                            track.scrollTo({ left: 0 });
                        }
                    });
                });
            })();
        </script>
    </section>
@endif
