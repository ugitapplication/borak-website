@extends('layouts.site')

@section('content')
    <div class="container container--wide page--search">
        <header class="page__header">
            <h1>Search</h1>

            <form method="GET" action="{{ route('search.index') }}" role="search" aria-label="Search the site" class="mt-6 flex max-w-2xl gap-2">
                <label for="site-search-input" class="sr-only">Search the site</label>
                <input
                    id="site-search-input"
                    name="q"
                    type="search"
                    value="{{ $query }}"
                    minlength="2"
                    maxlength="100"
                    autocomplete="off"
                    placeholder="Search projects, pages and documents"
                    class="min-h-11 w-full border border-line bg-surface px-3 py-2.5 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >
                <button
                    type="submit"
                    class="projects-era__btn projects-era__btn--sm shrink-0 self-center"
                >
                    <span class="projects-era__btn-fill" aria-hidden="true"></span>
                    <span class="projects-era__btn-label">
                        <span>Search</span>
                        <span aria-hidden="true">Search</span>
                    </span>
                </button>
            </form>
        </header>

        @if ($query === '')
            <p class="max-w-2xl text-sm text-muted">Type at least 2 characters to search projects, pages and investor documents.</p>
        @elseif ($tooShort)
            <p class="max-w-2xl text-sm text-muted" role="status">Please type at least 2 characters to search.</p>
        @elseif ($tooLong)
            <p class="max-w-2xl text-sm text-muted" role="status">Please keep your search to 100 characters or fewer.</p>
        @elseif ($total === 0)
            <div class="max-w-2xl border border-line bg-surface-subtle px-5 py-6" role="status">
                <p class="text-sm font-medium text-ink">No results for &ldquo;{{ $query }}&rdquo;.</p>
                <p class="mt-2 text-sm text-muted">Try a project name, a place, or a document title — or browse <a href="{{ route('projects.index') }}" class="text-accent hover:underline">all projects</a>.</p>
            </div>
        @else
            <p class="text-sm text-muted" role="status">{{ $total }} {{ $total === 1 ? 'result' : 'results' }} for &ldquo;{{ $query }}&rdquo;.</p>

            <div class="mt-8 grid gap-10">
                @if ($projects->isNotEmpty())
                    <section aria-labelledby="search-projects-heading">
                        <h2 id="search-projects-heading" class="text-lg font-semibold">Projects</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($projects as $project)
                                <li>
                                    <a href="{{ $project->publicUrl() }}" class="text-accent hover:underline">{{ $project->name }}</a>
                                    @if (filled($project->short_description))
                                        <p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 160) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($pages->isNotEmpty())
                    <section aria-labelledby="search-pages-heading">
                        <h2 id="search-pages-heading" class="text-lg font-semibold">Pages</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($pages as $page)
                                <li>
                                    <a href="{{ $page->publicUrl() }}" class="text-accent hover:underline">{{ $page->title }}</a>
                                    @if (filled($page->excerpt))
                                        <p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit(trim(strip_tags($page->excerpt)), 160) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($documents->isNotEmpty())
                    <section aria-labelledby="search-documents-heading">
                        <h2 id="search-documents-heading" class="text-lg font-semibold">Investor documents</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($documents as $document)
                                <li>
                                    <a href="{{ $document->downloadUrl() }}" class="text-accent hover:underline">{{ $document->title }}</a>
                                    @if (filled($document->summary))
                                        <p class="mt-1 text-sm text-muted">{{ \Illuminate\Support\Str::limit(trim(strip_tags($document->summary)), 160) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif
    </div>
@endsection
