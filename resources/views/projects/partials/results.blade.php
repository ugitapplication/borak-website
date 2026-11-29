{{--
    The listing's results: count, empty state, card grid and
    pagination. Rendered inside the full page and, on its own, as
    the fragment the instant-filter script swaps in — one source
    for both, so the two can never drift apart.
--}}
@php
    $settings = app(\App\Support\Settings\SettingsService::class);
@endphp

@if ($chips->isNotEmpty())
    <div class="mb-6 flex flex-wrap items-center gap-2" aria-label="Active filters" data-filter-chips>
        @foreach ($chips as $chip)
            <a
                href="{{ $chip['url'] }}"
                class="inline-flex min-h-9 items-center gap-2 border border-line bg-surface px-3 text-[13px] font-medium text-ink transition-colors hover:border-brand-500 hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                aria-label="Remove filter {{ $chip['label'] }}"
            >
                {{ $chip['label'] }}
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
            </a>
        @endforeach

        <a href="{{ route('projects.index') }}" class="inline-flex min-h-9 items-center px-2 text-[13px] font-semibold text-brand-500 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            Clear all
        </a>
    </div>
@endif

<p class="text-sm text-muted" role="status">
    {{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }} found.
</p>

@if ($projects->isEmpty())
    <div class="mt-6 border border-line bg-surface-subtle px-6 py-16 text-center">
        <h2 class="font-serif text-2xl font-normal">{{ $hasActiveFilters ? 'No projects match these filters' : 'No projects to show yet' }}</h2>
        <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-muted">
            @if ($hasActiveFilters)
                Try a different combination, or clear the filters to see every published project.
            @elseif ($activeCategory)
                There are currently no published projects in this category.
            @else
                Published {{ $settings->companyName() }} projects will appear here as soon as they are available.
            @endif
        </p>

        @if ($hasActiveFilters || $activeCategory)
            <div class="mt-7">
                <x-ui.button :href="route('projects.index')" variant="outline">
                    View all projects
                </x-ui.button>
            </div>
        @endif
    </div>
@else
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($projects as $project)
            {{-- No excerpt on the listing: the cover carries the
                 card, backed by name, location and facts. The
                 description's home is the project page itself —
                 on a scanning grid it only unbalances the rows. --}}
            @include('projects.partials.card', ['project' => $project, 'index' => $loop->index, 'showExcerpt' => false])
        @endforeach
    </div>

    <div class="mt-12" data-pagination>
        {{ $projects->links() }}
    </div>
@endif
