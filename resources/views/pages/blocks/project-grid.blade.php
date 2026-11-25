{{--
    Featured Projects — homepage project showcase.

    Follows the pattern used by the benchmark developers (bti, Concord,
    Emaar, Aldar): a light section, a quiet heading row, and a uniform grid
    of the site's standard project cards — the photograph leads, the card
    carries name, location and a short spec line, nothing more. Projects
    come from the block config: "featured" mode lists published projects
    flagged featured in the admin; "manual" mode lists the editor's picks.
    Status filter chips appear only when the shown projects span more than
    one status. Renders nothing when no project matches.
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

    $statuses = $projects
        ->map(fn (Project $project) => $project->project_status)
        ->unique()
        ->values();
    $showFilters = (bool) ($config['show_filters'] ?? true) && $statuses->count() > 1;
@endphp

@if ($projects->isNotEmpty())
    <section class="border-t border-line bg-surface text-ink" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            @if ($eyebrow !== '' || $heading !== '' || $showFilters || $showViewAll)
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6" data-reveal>
                    <div class="max-w-xl">
                        @if ($eyebrow !== '')
                            <p class="u-eyebrow">{{ $eyebrow }}</p>
                        @endif
                        @if ($heading !== '')
                            <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink">{{ $heading }}</h2>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($showFilters)
                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter projects by status">
                                <button
                                    type="button"
                                    class="featured-filter-chip border border-brand-500 bg-brand-500 px-3.5 py-2 text-[11px] font-semibold tracking-[0.14em] text-white uppercase transition-colors"
                                    data-featured-filter="all"
                                    data-block-ref="{{ $block->uuid }}"
                                    aria-pressed="true"
                                >All</button>
                                @foreach ($statuses as $status)
                                    <button
                                        type="button"
                                        class="featured-filter-chip border border-line bg-surface px-3.5 py-2 text-[11px] font-semibold tracking-[0.14em] text-ink-soft uppercase transition-colors hover:border-brand-400 hover:text-brand-700"
                                        data-featured-filter="{{ $status->value }}"
                                        data-block-ref="{{ $block->uuid }}"
                                        aria-pressed="false"
                                    >{{ $status->label() }}</button>
                                @endforeach
                            </div>
                        @endif

                        @if ($showViewAll)
                            <a href="{{ $config['view_all_url'] }}" class="link-line ml-2 text-sm font-medium text-accent">{{ $viewAllLabel }}</a>
                        @endif
                    </div>
                </div>
            @endif

            <div
                id="featured-grid-{{ $block->uuid }}"
                class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
            >
                @foreach ($projects as $project)
                    <div
                        data-featured-card
                        data-status="{{ $project->project_status->value }}"
                        data-reveal
                        @if (! $loop->first) style="transition-delay: {{ min($loop->index, 5) * 70 }}ms" @endif
                    >
                        @include('projects.partials.card', [
                            'project' => $project,
                            'showExcerpt' => $showExcerpt,
                        ])
                    </div>
                @endforeach
            </div>

            <p class="mt-10 hidden text-sm text-muted" data-featured-empty="{{ $block->uuid }}">No projects in this category yet.</p>
        </div>

        @if ($showFilters)
            <script>
                (function () {
                    var uuid = @json($block->uuid);
                    var grid = document.getElementById('featured-grid-' + uuid);
                    var empty = document.querySelector('[data-featured-empty="' + uuid + '"]');
                    var chips = document.querySelectorAll('[data-featured-filter][data-block-ref="' + uuid + '"]');

                    chips.forEach(function (chip) {
                        chip.addEventListener('click', function () {
                            var filter = chip.getAttribute('data-featured-filter');
                            var visible = 0;

                            chips.forEach(function (other) {
                                var isActive = other === chip;
                                other.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                                other.classList.toggle('border-brand-500', isActive);
                                other.classList.toggle('bg-brand-500', isActive);
                                other.classList.toggle('text-white', isActive);
                                other.classList.toggle('border-line', !isActive);
                                other.classList.toggle('bg-surface', !isActive);
                                other.classList.toggle('text-ink-soft', !isActive);
                            });

                            if (grid) {
                                grid.querySelectorAll('[data-featured-card]').forEach(function (card) {
                                    var show = filter === 'all' || card.getAttribute('data-status') === filter;
                                    card.classList.toggle('hidden', !show);
                                    if (show) { visible++; }
                                });
                            }

                            if (empty) {
                                empty.classList.toggle('hidden', visible !== 0);
                            }
                        });
                    });
                })();
            </script>
        @endif
    </section>
@endif
