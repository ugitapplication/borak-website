@extends('layouts.site')

@section('content')
    <div class="site-container error-page error-page--centered">
        <p class="error-page__giant">4<span class="error-page__giant-zero">0</span>4</p>

        <h1 class="error-page__title">Page not found</h1>

        <p class="error-page__text">The page you are looking for does not exist or has been moved.</p>

        <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="error-page__search flex items-center gap-2 rounded-full border border-line bg-surface px-2 py-2 shadow-[0_2px_16px_rgba(23,35,59,0.06)]">
            <label for="error-search" class="sr-only">Search projects</label>
            <span class="hidden shrink-0 items-center gap-2 px-3 text-sm font-semibold tracking-[0.08em] text-ink uppercase sm:flex">
                Find your address
            </span>
            <span class="flex min-w-0 flex-1 items-center gap-3 px-3">
                <svg class="h-5 w-5 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <input
                    id="error-search"
                    name="search"
                    type="search"
                    placeholder="Search by name, area or location"
                    class="min-w-0 flex-1 border-0 bg-transparent px-0 py-2 text-sm text-ink placeholder:text-muted focus:outline-none"
                >
            </span>
            <button
                type="submit"
                class="shrink-0 rounded-full border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                Search
            </button>
        </form>

        <div class="error-page__actions">
            <a href="{{ url('/') }}" class="projects-era__btn projects-era__btn--primary">
                <span class="projects-era__btn-fill" aria-hidden="true"></span>
                <span class="projects-era__btn-label">
                    <span>Go to homepage</span>
                    <span aria-hidden="true">Go to homepage</span>
                </span>
            </a>
        </div>
    </div>
@endsection
