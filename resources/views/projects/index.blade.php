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

        // Category pill URLs: the same query the chips build — every
        // other active filter kept, only the category swapped — so a
        // pill never drops a search or a sort the visitor already set.
        $pillUrl = function (?string $categorySlug) use ($filters) {
            $query = collect($filters)->except(['category', 'sort'])->filter(fn ($value) => filled($value))->all();

            if (filled($categorySlug)) {
                $query['category'] = $categorySlug;
            }

            if (filled($filters['sort'] ?? null) && ($filters['sort'] ?? null) !== \App\Support\Projects\ProjectFilterService::SORT_NEWEST) {
                $query['sort'] = $filters['sort'];
            }

            return route('projects.index', $query);
        };

    @endphp

    {{-- Photographic hero, the buyers/contact pattern: a published
         project's cover under the dark gradient (deep navy when no
         cover exists), breadcrumbs, the word-masked Gloock headline
         — the category name on a landing, "Projects" on the full
         list — and the shape of the portfolio: how many projects,
         in how many locations. A category landing keeps its own
         name and description as the headline, with a "Projects"
         kicker above it. --}}
    <section class="relative overflow-hidden bg-surface-dark text-on-dark" data-header-theme="dark">
        @if ($heroImage !== null)
            <div data-parallax="0.08" class="absolute inset-0 overflow-hidden" aria-hidden="true">
                <x-ui.image
                    :media="$heroImage"
                    :alt="''"
                    sizes="100vw"
                    :placeholder="false"
                    loading="eager"
                    fetchpriority="high"
                    data-hero-photo
                    class="hero-photo h-full w-full object-cover object-[50%_50%]"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-surface-dark/90 via-surface-dark/50 to-surface-dark/10"></div>
                <div class="absolute inset-x-0 top-0 h-44 bg-gradient-to-b from-surface-dark/75 to-transparent"></div>
            </div>
        @endif

        <div class="site-container relative">
            <div class="max-w-3xl pt-32 pb-14 md:pt-40 md:pb-20" data-hero-content>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="$crumbs" />

                @if ($activeCategory)
                    <p class="kicker kicker--on-dark mt-7">Projects</p>
                @endif

                <h1 class="projects-era__hero-title {{ $activeCategory ? 'mt-3' : 'mt-7' }} font-normal text-balance" data-word-reveal><span class="block">@foreach (preg_split('/\s+/', $activeCategory?->name ?? 'Projects', -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ 340 + $loop->index * 70 }}ms">{{ $word }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</span></h1>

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
            Type as pills (the template's filter row): one tap per
            category, the active one filled ink. They are plain links
            to the same URLs the form would build, so they work
            without JavaScript and stay bookmarkable. A category
            change is a landing-page navigation, not a filter tweak:
            the hero title, kicker and breadcrumb belong to the
            category, so the script below lets those links load
            fully; every other filter stays instant. The form keeps
            a hidden category field so a search or a sort never
            drops the category the visitor already picked.
        --}}
        <div class="projects-era__pills no-scrollbar mb-6 flex gap-2.5 overflow-x-auto pb-1 lg:flex-wrap lg:overflow-visible lg:pb-0" data-category-pills role="group" aria-label="Filter by type">
            <a href="{{ $pillUrl(null) }}" class="projects-era__pill {{ $activeCategory === null ? 'is-active' : '' }}" @if ($activeCategory === null) aria-current="true" @endif>All</a>
            @foreach ($categories as $category)
                <a href="{{ $pillUrl($category->slug) }}" class="projects-era__pill {{ $activeCategory?->slug === $category->slug ? 'is-active' : '' }}" @if ($activeCategory?->slug === $category->slug) aria-current="true" @endif>{{ $category->name }}</a>
            @endforeach
        </div>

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
                    <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">

                    <div class="lg:col-span-2">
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
                            data-default="{{ \App\Support\Projects\ProjectFilterService::SORT_NEWEST }}"
                            class="mt-1 min-h-11 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            @foreach ($sortOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center gap-3 bg-surface px-4 py-3 max-lg:border-t max-lg:border-line lg:static lg:col-span-6 lg:mx-0 lg:p-0">
                        <button type="submit" class="projects-era__btn projects-era__btn--primary">
                            <span class="projects-era__btn-fill" aria-hidden="true"></span>
                            <span class="projects-era__btn-label">
                                <span>
                                    <span class="lg:hidden">Show <span data-total-count>{{ $projects->total() }}</span> <span data-total-plural>{{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span></span>
                                    <span class="max-lg:hidden">Search projects</span>
                                </span>
                                <span aria-hidden="true">
                                    <span class="lg:hidden">Show <span data-total-count>{{ $projects->total() }}</span> <span data-total-plural>{{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span></span>
                                    <span class="max-lg:hidden">Search projects</span>
                                </span>
                            </span>
                        </button>

                        <a href="{{ route('projects.index') }}" class="projects-era__btn projects-era__btn--outline" data-clear-filters @if (! $hasActiveFilters) style="display: none" @endif>
                            <span class="projects-era__btn-fill" aria-hidden="true"></span>
                            <span class="projects-era__btn-label">
                                <span>Clear filters</span>
                                <span aria-hidden="true">Clear filters</span>
                            </span>
                        </a>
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
        <div class="bg-era-navy-deep px-6 py-12 text-on-dark md:p-14" data-reveal>
            <p class="u-eyebrow u-eyebrow--on-dark">Talk to sales</p>
            <h2 data-reveal="blur" class="mt-4 max-w-2xl font-display text-3xl leading-tight font-normal text-balance md:text-4xl">Tell us what you are looking for</h2>
            <p class="mt-4 max-w-xl leading-7 text-on-dark-muted">
                Location, size, budget — tell the sales team what you need and they will help you compare the options, including upcoming releases.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contact') }}" class="projects-era__btn projects-era__btn--light">
                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                    <span class="projects-era__btn-label">
                        <span>Contact the sales team</span>
                        <span aria-hidden="true">Contact the sales team</span>
                    </span>
                </a>

                @if (filled($contact['phone']))
                    <a href="{{ 'tel:'.preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="projects-era__btn projects-era__btn--ghost-light">
                        <span class="projects-era__btn-fill" aria-hidden="true"></span>
                        <span class="projects-era__btn-label">
                            <span>Call {{ $contact['phone'] }}</span>
                            <span aria-hidden="true">Call {{ $contact['phone'] }}</span>
                        </span>
                    </a>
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
                document.querySelectorAll('[data-clear-filters]').forEach(function (el) {
                    el.style.display = filterCount === '0' ? 'none' : '';
                });
            };

            var syncForm = function (url) {
                var params = new URL(url, window.location.origin).searchParams;
                form.querySelectorAll('[name]').forEach(function (field) {
                    // Pill and chip URLs drop parameters that sit at
                    // their default, so a missing parameter means
                    // "default", never "blank": the sort select carries
                    // its default in data-default, everything else
                    // defaults to empty. A value with no matching
                    // option is likewise reset, so a stale or unknown
                    // value can never blank a select.
                    var value = params.get(field.name);
                    if (value === null || value === '') {
                        value = field.hasAttribute('data-default') ? field.getAttribute('data-default') : '';
                    }
                    if (field.tagName === 'SELECT') {
                        var hasOption = Array.prototype.some.call(field.options, function (option) {
                            return option.value === value;
                        });
                        if (!hasOption) {
                            value = field.hasAttribute('data-default') ? field.getAttribute('data-default') : '';
                        }
                    }
                    field.value = value;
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
                var link = event.target.closest('#project-results [data-pagination] a, [data-filter-chips] a, [data-category-pills] a');
                if (!link) return;
                // A category change is a landing-page navigation, not a
                // filter tweak: the hero title, kicker and breadcrumb
                // belong to the category, and only a full load renders
                // them. Let those links navigate normally; every other
                // chip or pagination link swaps the fragment instantly.
                var linkCategory = new URL(link.href, window.location.origin).searchParams.get('category') || '';
                var currentCategory = new URL(window.location.href).searchParams.get('category') || '';
                if (linkCategory !== currentCategory) return;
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
                // Back/forward across a category change is the same
                // landing-page navigation as a pill click: the hero
                // belongs to the category, so reload it fully. Any
                // other history step is a filter tweak and swaps the
                // fragment. The active pill is the category the
                // server rendered for this page.
                var urlCategory = new URL(window.location.href).searchParams.get('category') || '';
                var activePill = document.querySelector('[data-category-pills] a.is-active');
                var renderedCategory = activePill ? (new URL(activePill.href, window.location.origin).searchParams.get('category') || '') : '';
                if (urlCategory !== renderedCategory) {
                    window.location.reload();
                    return;
                }
                syncForm(window.location.href);
                load(window.location.href, false);
            });
        })();
    </script>
@endsection
