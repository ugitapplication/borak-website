{{--
    Featured Projects — homepage project showcase (reference grid,
    2026-12-05).

    Exactly the template's project grid (ProjectsPage.tsx +
    index.css, read 2026-12-05): a huge stacked serif title
    ("Landmarks of Borak", one word per line), a "View all projects"
    pill whose fill rises from below on hover, and big landscape
    cards in a two-column grid — two per row, one per row on mobile
    (gap 48px vertical / 24px horizontal on desktop, 40px on
    mobile). No carousel, no arrows, no drag, no autoplay: the
    reference is a calm editorial grid, not a catalogue strip.
    Projects come from the block config: "featured" mode lists
    published projects flagged featured in the admin; "manual"
    mode lists the editor's picks. Renders nothing when no project
    matches. There are no filter chips here — filtering belongs to
    the projects listing page; the Featured section is a statement,
    not a tool.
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
@endphp

@if ($projects->isNotEmpty())
    <section class="border-t border-line bg-era-cream text-ink" data-arch data-block-uuid="{{ $block->uuid }}">
        <div class="site-container pt-16 pb-40 md:pt-24 md:pb-48">
            @if ($eyebrow !== '' || $heading !== '' || $showViewAll)
                <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-6" data-reveal>
                    <div>
                        @if ($eyebrow !== '')
                            <p class="u-eyebrow">{{ $eyebrow }}</p>
                        @endif
                        @if ($heading !== '')
                            <h2 data-reveal="blur" class="featured-era__title mt-4">
                                @foreach (preg_split('/\s+/', $heading, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word)
                                    <span class="block">{{ $word }}</span>
                                @endforeach
                            </h2>
                        @endif
                    </div>

                    @if ($showViewAll)
                        <a href="{{ $config['view_all_url'] }}" class="featured-era__view-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            <span class="featured-era__view-all-fill" aria-hidden="true"></span>
                            <span class="featured-era__view-all-label">
                                <span>{{ $viewAllLabel }}</span>
                                <span aria-hidden="true">{{ $viewAllLabel }}</span>
                            </span>
                        </a>
                    @endif
                </div>
            @endif

            <div class="mt-14 grid gap-x-6 gap-y-10 md:grid-cols-2 md:gap-y-12">
                @foreach ($projects as $project)
                    <div
                        data-featured-card
                        data-category="{{ $project->category?->slug ?? '' }}"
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
    </section>
@endif
