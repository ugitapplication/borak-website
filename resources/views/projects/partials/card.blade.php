@php
    $coverMedia = $project->coverReference?->media;
    $coverMedia = $coverMedia instanceof \App\Models\Media && $coverMedia->isPublic() && $coverMedia->isImage()
        ? $coverMedia
        : null;
    $location = collect([$project->area, $project->city])->filter(fn ($value) => filled($value))->implode(', ');
    // Optional override so block-based grids can hide the summary; defaults to visible.
    $showExcerpt = $showExcerpt ?? true;
    $summary = $showExcerpt && filled($project->short_description) ? \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 150) : null;

    // The same facts, in the same words, as the homepage showcase.
    $facts = array_filter([
        $project->land_area_value !== null && $project->land_area_unit !== null
            ? trim((string) $project->land_area_value).' '.$project->land_area_unit->label()
            : null,
        $project->total_units !== null ? $project->total_units.' units' : null,
        $project->expected_completion_at ? 'Handover '.$project->expected_completion_at->format('M Y') : null,
    ], fn ($value) => filled($value));

    $statusDot = match ($project->project_status) {
        \App\Enums\ProjectStatus::Ongoing => 'bg-brand-500',
        \App\Enums\ProjectStatus::Upcoming => 'bg-amber-500',
        \App\Enums\ProjectStatus::Completed => 'bg-emerald-600',
        default => 'bg-muted',
    };

    // Construction progress belongs on an ongoing card: it is the
    // figure the buyer is checking back for. The calculator returns
    // null when a project has no trustworthy figure, and the bar
    // simply stays off the card.
    $progress = $project->project_status === \App\Enums\ProjectStatus::Ongoing
        ? app(\App\Domain\Projects\Services\ConstructionProgressCalculator::class)->overall($project)
        : null;
@endphp

<article
    class="project-card group flex flex-col border border-line bg-surface"
    @isset($index) style="animation-delay: {{ min($index, 8) * 60 }}ms" @endisset
>
    <a
        href="{{ $project->publicUrl() }}"
        class="relative block aspect-[4/3] overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
        tabindex="-1"
        aria-hidden="true"
    >
        @if ($coverMedia)
            <x-ui.image
                :media="$coverMedia"
                alt=""
                sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
                class="project-card__img h-full w-full object-cover"
            />
        @else
            <span class="flex h-full items-center justify-center text-sm font-semibold tracking-[0.22em] text-muted uppercase">
                {{ app(\App\Support\Settings\SettingsService::class)->companyName() }}
            </span>
        @endif

        <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 bg-surface/90 px-2.5 py-1 text-[11px] font-semibold tracking-[0.08em] text-ink uppercase backdrop-blur">
            <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
            {{ $project->project_status->label() }}
        </span>

        {{-- The hover affordance: a brand arrow chip that settles
             into the cover's corner (see components.css — hover
             capable pointers only, motion-safe). --}}
        <span class="project-card__arrow absolute right-3 bottom-3 flex h-10 w-10 items-center justify-center rounded-full bg-brand-500 text-white" aria-hidden="true">
            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-6-6 6 6-6 6" /></svg>
        </span>
    </a>

    <div class="flex flex-1 flex-col gap-2.5 p-5">
        @if ($project->category)
            <p class="text-[11px] font-semibold tracking-[0.18em] text-muted uppercase">{{ $project->category->name }}</p>
        @endif

        <h3 class="font-serif text-[1.35rem] leading-snug font-normal">
            <a
                href="{{ $project->publicUrl() }}"
                class="transition-colors hover:text-brand-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                {{ $project->name }}
            </a>
        </h3>

        @if ($location !== '')
            <p class="text-sm text-muted">{{ $location }}</p>
        @endif

        @if ($facts !== [])
            <p class="text-sm text-ink-soft">{{ implode(' · ', $facts) }}</p>
        @endif

        @if ($progress !== null)
            <div class="mt-1">
                <p class="flex items-baseline justify-between text-xs">
                    <span class="tracking-[0.08em] text-muted uppercase">Construction progress</span>
                    <span class="font-semibold text-ink">{{ $progress }}%</span>
                </p>
                <div class="mt-1.5 h-1 bg-line" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Construction progress">
                    <div class="h-full bg-brand-500" style="width: {{ $progress }}%"></div>
                </div>
            </div>
        @endif

        @if ($summary)
            <p class="mt-auto pt-1.5 text-sm leading-6 text-muted">{{ $summary }}</p>
        @endif
    </div>
</article>
