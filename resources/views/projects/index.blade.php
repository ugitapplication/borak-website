@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $filters = $activeFilters ?? [];
        $hasActiveFilters = $hasActiveFilters ?? collect($filters)->except('sort')->filter(fn ($value) => filled($value))->isNotEmpty();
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
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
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
                    <span data-total-count>{{ $projects->total() }}</span> <span data-total-plural>{{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span>
                    @if ($locations->isNotEmpty())
                        · {{ $locations->count() }} {{ \Illuminate\Support\Str::plural('location', $locations->count()) }}
                    @endif
                </p>
            </div>
        </div>
    </section>

    <section class="site-container py-10 md:py-14">
        {{--
            Project filters (Navana pattern). A plain GET form, so the
            first render is server-side for SEO, filters are
            bookmarkable and shareable, and everything works without
            JavaScript. The script at the foot of the page then makes
            filtering instant: changes fetch only the results
            fragment and swap it in, keeping this URL contract.

            On mobile the panel becomes a bottom sheet over a slim
            sticky bar — the tall form itself never sticks to the
            screen. The sheet styling lives in components.css under
            html.js, so without JavaScript the panel simply renders
            in place under the bar.
        --}}
        <div class="project-filters sticky-under-header sticky top-16 z-30 lg:static" data-project-filters>
            <div class="flex items-center justify-between gap-3 border border-line bg-surface px-4 py-2 lg:hidden">
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    data-filters-open
                    aria-haspopup="dialog"
                >
                    <svg class="h-4.5 w-4.5 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4" /></svg>
                    Filters
                    <span data-filter-badge @if ($chips->isEmpty()) style="display: none" @endif class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-500 px-1.5 text-[11px] font-bold text-white">{{ $chips->count() }}</span>
                </button>

                <p class="text-sm text-muted">
                    <span data-total-count>{{ $projects->total() }}</span> <span data-total-plural>{{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span> found
                </p>
            </div>

            <div class="project-filters__backdrop" data-filters-close aria-hidden="true"></div>

            <div class="project-filters__panel border border-line bg-surface lg:px-5 lg:py-4" role="dialog" aria-modal="true" aria-label="Filter projects">
                <div class="flex items-center justify-between px-4 pt-4 lg:hidden">
                    <p class="font-serif text-xl">Filters</p>
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        data-filters-close
                        aria-label="Close filters"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Filter projects" class="grid gap-4 px-4 py-4 sm:grid-cols-2 lg:grid-cols-6 lg:p-0" data-filter-form>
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

                    <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center gap-3 bg-surface px-4 py-3 max-lg:border-t max-lg:border-line lg:static lg:col-span-6 lg:mx-0 lg:p-0">
                        <x-ui.button type="submit" variant="primary">
                            <span class="lg:hidden">Show <span data-total-count>{{ $projects->total() }}</span> <span data-total-plural>{{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span></span>
                            <span class="max-lg:hidden">Search projects</span>
                        </x-ui.button>

                        @if ($hasActiveFilters)
                            <x-ui.button :href="route('projects.index')" variant="outline">
                                Clear filters
                            </x-ui.button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="project-results mt-8 scroll-mt-32" id="project-results" aria-live="polite">
            @include('projects.partials.results')
        </div>
    </section>

    {{-- The listing never dead-ends: a buyer who has not found the
         right project here is one step from the sales team. --}}
    <section class="site-container pb-16 md:pb-24">
        <div class="bg-surface-dark px-6 py-12 text-on-dark md:p-14" data-reveal>
            <p class="u-eyebrow u-eyebrow--on-dark">Talk to sales</p>
            <h2 data-reveal="blur" class="mt-4 max-w-2xl font-serif text-3xl leading-tight font-normal text-balance md:text-4xl">Tell us what you are looking for</h2>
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

    {{-- Instant filtering + the mobile filter sheet. Progressive
         enhancement only: the form submits as a plain GET without
         JavaScript, and every URL this script builds is the same
         URL the server renders for crawlers and shared links. --}}
    <script>
        (function () {
            var wrap = document.querySelector('[data-project-filters]');
            var form = document.querySelector('[data-filter-form]');
            var results = document.getElementById('project-results');
            if (!wrap || !form || !results) return;

            var closeSheet = function () {
                wrap.classList.remove('is-open');
                document.body.style.overflow = '';
            };
            var openSheet = function () {
                wrap.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            };

            wrap.querySelectorAll('[data-filters-open]').forEach(function (el) {
                el.addEventListener('click', openSheet);
            });
            wrap.querySelectorAll('[data-filters-close]').forEach(function (el) {
                el.addEventListener('click', closeSheet);
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeSheet();
            });

            var controller = null;

            var syncCounts = function (total, filterCount) {
                document.querySelectorAll('[data-total-count]').forEach(function (el) {
                    el.textContent = total;
                });
                document.querySelectorAll('[data-total-plural]').forEach(function (el) {
                    el.textContent = total === '1' ? 'project' : 'projects';
                });
                document.querySelectorAll('[data-filter-badge]').forEach(function (el) {
                    el.textContent = filterCount;
                    el.style.display = filterCount === '0' ? 'none' : '';
                });
            };

            var syncForm = function (url) {
                var params = new URL(url, window.location.origin).searchParams;
                form.querySelectorAll('[name]').forEach(function (field) {
                    field.value = params.get(field.name) || '';
                });
            };

            var load = function (url, push) {
                if (controller) controller.abort();
                controller = new AbortController();
                results.classList.add('is-loading');

                fetch(url, {
                    headers: { 'X-Projects-Fragment': '1' },
                    signal: controller.signal
                }).then(function (response) {
                    var total = response.headers.get('X-Result-Count');
                    var filterCount = response.headers.get('X-Filter-Count');
                    return response.text().then(function (html) {
                        return { html: html, total: total, filterCount: filterCount };
                    });
                }).then(function (data) {
                    results.innerHTML = data.html;
                    if (data.total !== null) syncCounts(data.total, data.filterCount || '0');
                    if (push) window.history.pushState({}, '', url);
                }).catch(function (error) {
                    if (error.name !== 'AbortError') {
                        // The enhancement failed; fall back to the
                        // plain navigation the form would have made.
                        window.location.href = url;
                    }
                }).finally(function () {
                    results.classList.remove('is-loading');
                });
            };

            var formUrl = function () {
                var params = new URLSearchParams();
                new FormData(form).forEach(function (value, key) {
                    if (value !== '' && value !== null) params.set(key, value);
                });
                var query = params.toString();
                return form.action + (query ? '?' + query : '');
            };

            form.addEventListener('change', function () {
                load(formUrl(), true);
            });

            var searchField = form.querySelector('[name="search"]');
            var debounce = null;
            if (searchField) {
                searchField.addEventListener('input', function () {
                    window.clearTimeout(debounce);
                    debounce = window.setTimeout(function () {
                        load(formUrl(), true);
                    }, 400);
                });
            }

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                load(formUrl(), true);
                closeSheet();
            });

            document.addEventListener('click', function (event) {
                var link = event.target.closest('#project-results [data-pagination] a, [data-filter-chips] a');
                if (!link) return;
                event.preventDefault();
                load(link.href, true);
                syncForm(link.href);
                if (link.closest('#project-results')) {
                    // Scroll through Lenis when it is active so the native
                    // smooth scroll does not fight its scroll loop. Offset
                    // 0 preserves today's geometry exactly.
                    if (window.__lenis) {
                        window.__lenis.scrollTo(results, { offset: 0, duration: 1.2 });
                    } else {
                        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            });

            window.addEventListener('popstate', function () {
                syncForm(window.location.href);
                load(window.location.href, false);
            });
        })();
    </script>
@endsection
