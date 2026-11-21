@php
    use App\Models\Project;

    $ids = array_values(array_unique(array_map('intval', (array) $config['project_ids'])));
    $limit = max(1, min(12, (int) $config['limit']));

    $projects = Project::query()
        ->published()
        ->whereIn('id', $ids)
        ->with(['category', 'coverReference.media'])
        ->get()
        ->keyBy('id');

    $ordered = collect($ids)
        ->map(fn (int $id) => $projects->get($id))
        ->filter()
        ->take($limit)
        ->values();

    $columns = (int) $config['columns'];
    $gridClass = match ($columns) {
        2 => 'sm:grid-cols-2',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
    $showExcerpt = (bool) ($config['show_excerpt'] ?? true);
@endphp

@if ($ordered->isNotEmpty())
    <section class="site-container py-12 md:py-16" data-block-uuid="{{ $block->uuid }}">
        <div class="grid gap-6 {{ $gridClass }}">
            @foreach ($ordered as $project)
                @include('projects.partials.card', ['project' => $project, 'showExcerpt' => $showExcerpt])
            @endforeach
        </div>
    </section>
@endif
