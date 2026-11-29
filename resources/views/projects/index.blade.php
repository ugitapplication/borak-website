@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $filters = $activeFilters ?? [];
        $hasActiveFilters = collect($filters)->except('sort')->filter(fn ($value) => filled($value))->isNotEmpty();
        $contact = $settings->contact();
        $crumbs = $activeCategory
            ? [['label' => 'Home', 'url' => url('/')], ['label' => 'Projects', 'url' => route('projects.index')], ['label' => $activeCategory->name]]
            : [['label' => 'Home', 'url' => url('/')], ['label' => 'Projects']];
    @endphp

    {{-- A dedicated hero like the other main pages: a published
         project's cover under the dark gradient (deep navy when no
         cover exists), breadcrumbs, and the shape of the portfolio —
         how many projects, in how many locations. A category landing
         keeps its own name and description as the headline. --}}
    <section class="relative overflow-hidden bg-surface-dark text-on-dark">
        @if ($heroImage !== null)
            <div class="absolute inset-0" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    class="h-full w-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark via-surface-dark/85 to-surface-dark/45"></div>
                <div class="absolute inset-0 bg-surface-dark/25"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl {{ $heroImage !== null ? 'pt-32 pb-14 md:pt-40 md:pb-20' : 'py-14 md:py-20' }}" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />

                <h1 class="mt-7 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $activeCategory?->name ?? 'Projects' }}</h1>

                @if (filled($activeCategory?->description))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $activeCategory->description }}</p>
                @elseif (filled($settings->companyDescription()))
                    <p class="mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $settings->companyDescription() }}</p>
                @endif

                <p class="mt-7 border-t border-white/15 pt-5 text-sm text-on-dark-muted">
                    {{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}
                    @if ($locations->isNotEmpty())
                        · {{ $locations->count() }} {{ \Illuminate\Support\Str::plural('location', $locations->count()) }}
                    @endif
                </p>
            </div>
        </div>
    </section>

    <section class="site-container py-10 md:py-14">
        {{--
            Project filters (Navana pattern). A plain GET form, so
            filters work without JavaScript, are bookmarkable and
            shareable, and the page is server-rendered for SEO. The bar
            sticks below the site header while the results scroll; on
            small screens the filters collapse behind a <details>
            element — no JS-only bottom sheet that can fail to open.
        --}}
        <div class="sticky top-16 z-20 border border-line bg-surface px-4 py-4 md:px-5">
            <details data-project-filters @if ($hasActiveFilters) open @endif>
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
                        <x-ui.button type="submit" variant="primary">
                            Search projects
                        </x-ui.button>

                        @if ($hasActiveFilters)
                            <x-ui.button :href="route('projects.index')" variant="outline">
                                Clear filters
                            </x-ui.button>
                        @endif
                    </div>
                </form>
            </details>
        </div>

        <p class="mt-8 text-sm text-muted" role="status">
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
                    @include('projects.partials.card', ['project' => $project])
                @endforeach
            </div>

            <div class="mt-12">
                {{ $projects->links() }}
            </div>
        @endif
    </section>

    {{-- The listing never dead-ends: a buyer who has not found the
         right project here is one step from the sales team. --}}
    <section class="site-container pb-16 md:pb-24">
        <div class="bg-surface-dark px-6 py-12 text-on-dark md:p-14" data-reveal>
            <p class="u-eyebrow u-eyebrow--on-dark">Talk to sales</p>
            <h2 class="mt-4 max-w-2xl font-serif text-3xl leading-tight font-normal text-balance md:text-4xl">Tell us what you are looking for</h2>
            <p class="mt-4 max-w-xl leading-7 text-on-dark-muted">
                Location, size, budget — tell the sales team what you need and they will help you compare the options, including upcoming releases.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <x-ui.button :href="route('contact')" variant="light" size="lg">
                    Contact the sales team
                </x-ui.button>

                @if (filled($contact['phone']))
                    <x-ui.button :href="'tel:'.preg_replace('/[^0-9+]/', '', $contact['phone'])" variant="outline-light" size="lg">
                        Call {{ $contact['phone'] }}
                    </x-ui.button>
                @endif
            </div>
        </div>
    </section>

    {{-- The filter <details> is the mobile collapse; on desktop the
         form is simply the bar, so the script holds it open there.
         Without JavaScript the desktop bar stays shut — the one
         degradation, accepted for a no-JS mobile pattern that can
         never fail to open. --}}
    <script>
        (function () {
            var details = document.querySelector('[data-project-filters]');
            if (!details) return;
            var holdOpen = function () {
                if (window.innerWidth >= 640) details.open = true;
            };
            holdOpen();
            window.addEventListener('resize', holdOpen);
        })();
    </script>
@endsection
