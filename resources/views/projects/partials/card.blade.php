@php
    $coverMedia = $project->coverReference?->media;
    $coverMedia = $coverMedia instanceof \App\Models\Media && $coverMedia->isPublic() && $coverMedia->isImage()
        ? $coverMedia
        : null;
    $coverUrl = $coverMedia ? app(\App\Support\Media\MediaUrlResolver::class)->url($coverMedia, 'medium') : null;
    $location = collect([$project->area, $project->city])->filter(fn ($value) => filled($value))->implode(', ');
    // Optional override so block-based grids can hide the summary; defaults to visible.
    $showExcerpt = $showExcerpt ?? true;
    $summary = $showExcerpt && filled($project->short_description) ? \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 150) : null;
@endphp

<article class="group flex flex-col overflow-hidden border border-line bg-surface transition-shadow hover:shadow-md">
    <a
        href="{{ $project->publicUrl() }}"
        class="block aspect-[4/3] overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
        tabindex="-1"
        aria-hidden="true"
    >
        @if ($coverUrl)
            <img
                src="{{ $coverUrl }}"
                alt=""
                width="{{ $coverMedia->width }}"
                height="{{ $coverMedia->height }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
            >
        @else
            <span class="flex h-full items-center justify-center text-sm font-semibold tracking-[0.22em] text-muted uppercase">
                {{ app(\App\Support\Settings\SettingsService::class)->companyName() }}
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col gap-3 p-5">
        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
            @if ($project->category)
                <span class="border border-line px-2 py-0.5">{{ $project->category->name }}</span>
            @endif
            <span>{{ $project->project_status->label() }}</span>
        </p>

        <h3 class="text-lg font-semibold leading-snug">
            <a
                href="{{ $project->publicUrl() }}"
                class="transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                {{ $project->name }}
            </a>
        </h3>

        @if ($location !== '')
            <p class="text-sm text-muted">{{ $location }}</p>
        @endif

        @php
            $cardSpecs = array_filter([
                $project->land_area_value !== null && $project->land_area_unit !== null
                    ? trim((string) $project->land_area_value).' '.$project->land_area_unit->label()
                    : null,
                $project->total_units !== null ? $project->total_units.' units' : null,
            ], fn ($value) => filled($value));
        @endphp

        @if ($cardSpecs !== [])
            <p class="text-sm text-muted">{{ implode(' · ', $cardSpecs) }}</p>
        @endif

        <p class="text-sm text-muted">Enquire for price</p>

        @if ($summary)
            <p class="mt-auto text-sm text-muted">{{ $summary }}</p>
        @endif
    </div>
</article>
