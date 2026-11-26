{{--
    Showcase card — the homepage featured-projects card.

    Portrait, photograph-led, in the manner of the benchmark developers
    (Concord, Navana): the image fills the card, the category rides on a
    small glass tag at the image's top-right corner, and the name,
    location and status sit below it — the status always visible, since
    touch screens have no hover. On hover-capable screens a panel rises
    over the foot of the photograph with the remaining facts (land,
    units, handover); touch users tap through to the project page.
--}}
@php
    $coverMedia = $project->coverReference?->media;
    $coverMedia = $coverMedia instanceof \App\Models\Media && $coverMedia->isPublic() && $coverMedia->isImage()
        ? $coverMedia
        : null;
    $location = collect([$project->area, $project->city])->filter(fn ($value) => filled($value))->implode(', ');
    $showExcerpt = $showExcerpt ?? false;
    $summary = $showExcerpt && filled($project->short_description) ? \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 110) : null;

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
@endphp

<article class="group relative">
    <a
        href="{{ $project->publicUrl() }}"
        class="relative block aspect-[3/4] overflow-hidden bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent"
        tabindex="-1"
        aria-hidden="true"
    >
        @if ($coverMedia)
            <x-ui.image
                :media="$coverMedia"
                alt=""
                sizes="(max-width: 640px) 78vw, (max-width: 1024px) 46vw, 32vw"
                class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
            />
        @else
            <span class="flex h-full items-center justify-center px-6 text-center text-sm font-semibold tracking-[0.22em] text-muted uppercase">
                {{ app(\App\Support\Settings\SettingsService::class)->companyName() }}
            </span>
        @endif

        @if ($project->category)
            {{-- Category tag: the company-intro label treatment (white chip,
                 ink letterspaced type, blue rule) turned vertical and hung
                 from the top-right of the photograph. --}}
            <span class="absolute top-0 right-0 z-[2] border-b-2 border-brand-500 bg-surface/70 px-1.5 py-2.5 shadow-sm backdrop-blur-md" aria-hidden="true">
                <span class="block text-[10px] font-semibold tracking-[0.25em] text-ink uppercase [writing-mode:vertical-rl]">
                    {{ $project->category->name }}
                </span>
            </span>
        @endif

        <span class="absolute inset-x-0 bottom-0 hidden translate-y-full bg-surface-dark/90 text-on-dark backdrop-blur-sm transition-transform duration-500 ease-out group-hover:translate-y-0 md:block">
            <span class="block px-5 py-4">
                @if ($facts !== [])
                    <span class="block text-[13px] leading-relaxed text-on-dark-muted">{{ implode(' · ', $facts) }}</span>
                @endif
                @if ($summary)
                    <span class="mt-1.5 block text-[13px] leading-relaxed text-on-dark-muted">{{ $summary }}</span>
                @endif
                <span class="mt-2.5 flex items-center gap-2 text-[13px] font-semibold text-brand-300">
                    View project
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12h15m0 0-6-6m6 6-6 6"/></svg>
                </span>
            </span>
        </span>
    </a>

    <h3 class="mt-4 font-serif text-[1.45rem] leading-snug text-ink">
        <a
            href="{{ $project->publicUrl() }}"
            class="transition-colors after:absolute after:inset-0 group-hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent"
        >
            {{ $project->name }}
        </a>
    </h3>

    @if ($location !== '')
        <p class="mt-1 flex items-center gap-1.5 text-sm text-muted">
            <svg class="h-4 w-4 shrink-0 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
            {{ $location }}
        </p>
    @endif

    <p class="mt-2 flex items-center gap-1.5 text-[11px] font-semibold tracking-[0.18em] text-ink-soft uppercase">
        <span class="h-1.5 w-1.5 rounded-full {{ $statusDot }}" aria-hidden="true"></span>
        {{ $project->project_status->label() }}
    </p>
</article>
