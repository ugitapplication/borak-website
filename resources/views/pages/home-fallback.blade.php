@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
        $filters = app(\App\Support\Projects\ProjectFilterService::class);
        $searchCategories = $filters->categories();
        $searchLocations = $filters->locations();
    @endphp

    <div class="container">
        <article class="page">
            <header class="page__header">
                <h1>{{ $settings->companyName() }}</h1>

                @if (filled($settings->tagline()))
                    <p class="page__excerpt">{{ $settings->tagline() }}</p>
                @endif
            </header>

            @if (filled($settings->companyDescription()))
                <div class="page__content">
                    <p>{{ $settings->companyDescription() }}</p>
                </div>
            @else
                <div class="page__content">
                    <p>Homepage content will appear here once it is published.</p>
                </div>
            @endif
        </article>
    </div>

    {{--
        Hero search (Phase 2). A plain GET form to /projects, so it works
        without JavaScript and the search is bookmarkable. Type and location
        come from the CMS / published projects — never hard-coded.
        Trust statistics are deliberately omitted: no years/projects/units
        figure has been verified yet, and an invented number would be a
        liability for a public company (see docs/CONTENT_PACK.md).
    --}}
    <section aria-labelledby="home-search-heading" class="border-t border-line bg-surface-subtle">
        <div class="container container--wide">
            <h2 id="home-search-heading" class="text-lg font-semibold">Find a project</h2>

            <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="home-search-type" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Type</label>
                    <select
                        id="home-search-type"
                        name="category"
                        class="mt-1 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <option value="">All types</option>
                        @foreach ($searchCategories as $category)
                            <option value="{{ $category->slug }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home-search-location" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Location</label>
                    <select
                        id="home-search-location"
                        name="location"
                        class="mt-1 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <option value="">All locations</option>
                        @foreach ($searchLocations as $location)
                            <option value="{{ $location }}">{{ $location }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home-search-size" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Land size</label>
                    <select
                        id="home-search-size"
                        name="size"
                        class="mt-1 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <option value="">Any size</option>
                        @foreach (\App\Support\Projects\ProjectFilterService::sizeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home-search-status" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Status</label>
                    <select
                        id="home-search-status"
                        name="status"
                        class="mt-1 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <option value="">All statuses</option>
                        @foreach (\App\Support\Projects\ProjectFilterService::statusOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        Search projects
                    </button>
                </div>
            </form>
        </div>
    </section>

    @include('projects.partials.featured', ['featuredProjects' => $featuredProjects ?? collect()])

    <section aria-labelledby="home-enquiry-heading" class="border-t border-line">
        <div class="container container--wide">
            <h2 id="home-enquiry-heading" class="text-lg font-semibold">Talk to the sales team</h2>
            <p class="mt-2 max-w-2xl text-sm text-muted">Have a question about a project, or want to book a site visit? Send an enquiry and the sales team will get back to you.</p>
            <a
                href="{{ route('contact') }}"
                class="mt-6 inline-flex items-center gap-2 border border-accent bg-accent px-6 py-3 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                Enquire
            </a>
        </div>
    </section>
@endsection
