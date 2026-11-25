@php
    $coverMedia = $project->coverReference?->media;
    $coverMedia = $coverMedia instanceof \App\Models\Media && $coverMedia->isPublic() && $coverMedia->isImage()
        ? $coverMedia
        : null;
    $location = collect([$project->area, $project->city])->filter(fn ($value) => filled($value))->implode(', ');
    $showExcerpt = $showExcerpt ?? true;
    $summary = $showExcerpt && filled($project->short_description) ? \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 120) : null;
    $progressPercentage = $progressPercentage ?? null;

    $specs = array_filter([
        $project->land_area_value !== null && $project->land_area_unit !== null
            ? trim((string) $project->land_area_value).' '.$project->land_area_unit->label()
            : null,
        $project->total_units !== null ? $project->total_units.' units' : null,
        $project->floor_count !== null ? $project->floor_count.' floors' : null,
        $project->project_status !== \App\Enums\ProjectStatus::Completed && $project->expected_completion_at !== null
            ? 'Handover '.$project->expected_completion_at->format('M Y')
            : null,
    ], fn ($value) => filled($value));
@endphp

<article class="group relative h-full w-full overflow-hidden bg-ink" data-status="{{ $project->project_status->value }}">
    @if ($coverMedia)
        <x-ui.image
            :media="$coverMedia"
            alt=""
            sizes="(max-width: 1024px) 85vw, 50vw"
            class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
        />
    @else
        <span class="absolute inset-0 flex items-center justify-center text-sm font-semibold tracking-[0.22em] text-on-dark/50 uppercase">
            {{ app(\App\Support\Settings\SettingsService::class)->companyName() }}
        </span>
    @endif

    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-black/5" aria-hidden="true"></div>

    <p class="absolute top-4 left-4">
        <span class="border border-brass-300/40 bg-surface-dark/70 px-2.5 py-1 text-[10px] font-semibold tracking-[0.18em] text-brass-200 uppercase backdrop-blur-sm">
            {{ $project->project_status->label() }}
        </span>
        @if ($project->category)
            <span class="ml-2 hidden text-[10px] font-medium tracking-[0.18em] text-on-dark/70 uppercase sm:inline">
                {{ $project->category->name }}
            </span>
        @endif
    </p>

    <div class="absolute right-0 bottom-0 left-0 p-5 md:p-6">
        <h3 class="font-serif text-2xl leading-snug font-normal text-on-dark">
            <a
                href="{{ $project->publicUrl() }}"
                class="after:absolute after:inset-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brass-300"
            >
                {{ $project->name }}
            </a>
        </h3>

        @if ($location !== '')
            <p class="mt-1.5 text-sm text-on-dark/75">{{ $location }}</p>
        @endif

        @if ($specs !== [])
            <p class="mt-3 text-[11px] font-medium tracking-[0.14em] text-on-dark/70 uppercase">{{ implode(' · ', $specs) }}</p>
        @endif

        @if ($summary)
            <p class="mt-3 line-clamp-2 max-w-md text-sm leading-relaxed text-on-dark/75">{{ $summary }}</p>
        @endif

        @if ($progressPercentage !== null)
            <div class="mt-4">
                <div class="h-[3px] w-full overflow-hidden rounded-full bg-white/20" role="progressbar" aria-label="Construction progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercentage }}">
                    <div class="h-full rounded-full bg-brass-300" style="width: {{ $progressPercentage }}%"></div>
                </div>
                <p class="mt-2 flex items-center justify-between text-[10px] font-medium tracking-[0.16em] text-brass-200 uppercase">
                    <span>Construction progress</span>
                    <span>{{ $progressPercentage }}%</span>
                </p>
            </div>
        @endif
    </div>
</article>
