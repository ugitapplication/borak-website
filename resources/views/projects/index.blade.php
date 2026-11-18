@extends('layouts.site')

@section('content')
    @php
        $settings = app(\App\Support\Settings\SettingsService::class);
    @endphp

    <div class="container container--wide page--projects">
        <header class="page__header">
            <h1>{{ $activeCategory?->name ?? 'Projects' }}</h1>

            @if (filled($activeCategory?->description))
                <p class="page__excerpt">{{ $activeCategory->description }}</p>
            @elseif (! $activeCategory)
                <p class="page__excerpt">{{ $settings->tagline() }}</p>
            @endif
        </header>

        @if ($categories->isNotEmpty())
            <nav aria-label="Project categories" class="mb-10 flex flex-wrap gap-2">
                <a
                    href="{{ route('projects.index') }}"
                    class="border px-4 py-2 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent {{ $activeCategory === null ? 'border-accent bg-accent text-surface' : 'border-line text-muted hover:border-accent hover:text-accent' }}"
                    @if ($activeCategory === null) aria-current="page" @endif
                >
                    All projects
                </a>

                @foreach ($categories as $category)
                    <a
                        href="{{ route('projects.index', ['category' => $category->slug]) }}"
                        class="border px-4 py-2 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent {{ $activeCategory?->is($category) ? 'border-accent bg-accent text-surface' : 'border-line text-muted hover:border-accent hover:text-accent' }}"
                        @if ($activeCategory?->is($category)) aria-current="page" @endif
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if ($projects->isEmpty())
            <div class="border border-line bg-surface-subtle px-6 py-16 text-center">
                <h2 class="text-lg font-semibold">No projects to show yet</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-muted">
                    @if ($activeCategory)
                        There are currently no published projects in this category.
                    @else
                        Published {{ $settings->companyName() }} projects will appear here as soon as they are available.
                    @endif
                </p>

                @if ($activeCategory)
                    <a
                        href="{{ route('projects.index') }}"
                        class="mt-6 inline-flex items-center gap-2 border border-accent px-5 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-accent hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        View all projects
                    </a>
                @endif
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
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
