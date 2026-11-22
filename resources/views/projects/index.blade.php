@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $filters = $activeFilters ?? [];
        $hasActiveFilters = collect($filters)->except('sort')->filter(fn ($value) => filled($value))->isNotEmpty();
    @endphp

    <div class="container container--wide page--projects">
        <header class="page__header">
            <h1>{{ $activeCategory?->name ?? 'Projects' }}</h1>

            @if (filled($activeCategory?->description))
                <p class="page__excerpt">{{ $activeCategory->description }}</p>
            @else
                <p class="page__excerpt">{{ $settings->tagline() }}</p>
            @endif
        </header>

        {{--
            Project filters (Phase 2, Navana pattern). A plain GET form, so
            filters work without JavaScript, are bookmarkable and shareable,
            and the page is server-rendered for SEO. On small screens the
            filters collapse behind a <details> element — no JS-only
            bottom sheet that can fail to open.
        --}}
        <div class="sticky top-0 z-10 border border-line bg-surface py-4">
            <details @if ($hasActiveFilters) open @endif>
                <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:hidden">
                    Filter projects
                    @if ($hasActiveFilters)
                        <span class="text-accent">(filters applied)</span>
                    @endif
                </summary>

                <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Filter projects" class="mt-4 grid gap-4 sm:mt-0 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label for="filter-search" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Search</label>
                        <input
                            id="filter-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Name, address or area"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                    </div>

                    <div>
                        <label for="filter-category" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Type</label>
                        <select
                            id="filter-category"
                            name="category"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <option value="">All types</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? null) === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-location" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Location</label>
                        <select
                            id="filter-location"
                            name="location"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <option value="">All locations</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location }}" @selected(($filters['location'] ?? null) === $location)>{{ $location }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-size" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Land size</label>
                        <select
                            id="filter-size"
                            name="size"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <option value="">Any size</option>
                            @foreach ($sizeOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['size'] ?? null) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-status" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Status</label>
                        <select
                            id="filter-status"
                            name="status"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            <option value="">All statuses</option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-sort" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Sort by</label>
                        <select
                            id="filter-sort"
                            name="sort"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            @foreach ($sortOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-end gap-3 lg:col-span-6">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            Search projects
                        </button>

                        @if ($hasActiveFilters)
                            <a
                                href="{{ route('projects.index') }}"
                                class="inline-flex min-h-11 items-center gap-2 border border-line px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            >
                                Clear filters
                            </a>
                        @endif
                    </div>
                </form>
            </details>
        </div>

        <p class="mt-6 text-sm text-muted" role="status">
            {{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }} found.
        </p>

        @if ($projects->isEmpty())
            <div class="mt-6 border border-line bg-surface-subtle px-6 py-16 text-center">
                <h2 class="text-lg font-semibold">{{ $hasActiveFilters ? 'No projects match these filters' : 'No projects to show yet' }}</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-muted">
                    @if ($hasActiveFilters)
                        Try a different combination, or clear the filters to see every published project.
                    @elseif ($activeCategory)
                        There are currently no published projects in this category.
                    @else
                        Published {{ $settings->companyName() }} projects will appear here as soon as they are available.
                    @endif
                </p>

                @if ($hasActiveFilters || $activeCategory)
                    <a
                        href="{{ route('projects.index') }}"
                        class="mt-6 inline-flex min-h-11 items-center gap-2 border border-accent px-5 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-accent hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        View all projects
                    </a>
                @endif
            </div>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $project)
                    @include('projects.partials.card', ['project' => $project])
                @endforeach
            </div>

            <div class="mt-12">
                {{ $projects->links() }}
            </div>
        @endif
    </div>
@endsection
