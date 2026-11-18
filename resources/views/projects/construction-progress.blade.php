@extends('layouts.site')

@section('content')
    <div class="container container--wide page--project">
        <nav aria-label="Breadcrumb" class="mb-8 text-sm text-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ url('/') }}" class="transition-colors hover:text-accent">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects.index') }}" class="transition-colors hover:text-accent">Projects</a></li>
                @if ($project->category)
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ route('projects.index', ['category' => $project->category->slug]) }}" class="transition-colors hover:text-accent">
                            {{ $project->category->name }}
                        </a>
                    </li>
                @endif
                <li aria-hidden="true">/</li>
                <li><a href="{{ $project->publicUrl() }}" class="transition-colors hover:text-accent">{{ $project->name }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink">Construction progress</li>
            </ol>
        </nav>

        <header class="page__header">
            <h1>Construction progress</h1>
            <p class="page__excerpt">{{ $project->name }}</p>
        </header>

        <section aria-labelledby="construction-progress-overall-heading" class="mb-12">
            <h2 id="construction-progress-overall-heading" class="text-lg font-semibold">Overall progress</h2>

            <div class="mt-6 border-t border-line pt-6">
                <x-project.progress-summary :report="$report" />
            </div>
        </section>

        @if ($report->workItems->isNotEmpty())
            <section aria-labelledby="construction-progress-items-heading" class="mb-12">
                <h2 id="construction-progress-items-heading" class="text-lg font-semibold">Breakdown by work item</h2>

                <ul class="mt-6 divide-y divide-line border-t border-b border-line">
                    @foreach ($report->workItems as $item)
                        <li class="py-5">
                            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                                <p class="min-w-0 text-sm font-medium text-ink">{{ $item['name'] }}</p>
                                <span class="rounded-full border border-line px-3 py-1 text-[10px] font-semibold tracking-[0.12em] text-muted uppercase">{{ $item['status'] }}</span>
                                <span class="text-sm font-semibold text-ink tabular-nums">{{ $item['percentage'] }}%</span>
                            </div>
                            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Progress for {{ $item['name'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percentage'] }}">
                                <div class="h-full bg-accent" style="width: {{ $item['percentage'] }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <a
            href="{{ $project->publicUrl() }}"
            class="inline-flex items-center gap-2 border border-accent px-5 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-accent hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
        >
            <span aria-hidden="true">&larr;</span>
            Back to {{ $project->name }}
        </a>
    </div>
@endsection
