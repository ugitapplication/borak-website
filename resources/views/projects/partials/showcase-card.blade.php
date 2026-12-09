{{--
    Showcase card — the homepage featured-projects card (reference
    grid, 2026-12-05).

    Exactly the template's project grid card (ProjectsPage.tsx +
    index.css, read 2026-12-05): a big landscape photograph at
    aspect 4/3, then below it the editorial line — the address in
    small caps on the left (11px, regular, 0.6 opacity), the
    construction status as an outlined pill on the right (9px bold,
    28px high) — then the uppercase serif name at
    clamp(28px, 2.4vw, 40px) in the display font, a 13px
    description, and a visible "View project" link (11px bold).
    Availability (For sale / For rent) is a second, blue-outlined
    pill next to the status — static and quiet, never an animated
    banner on the photograph. No category tag on the image, no
    hover panel: the reference card is a statement, not a tool.
    A description that only repeats the project name is hidden —
    it reads as a mistake, not a description.
--}}
@php
    $coverMedia = $project->coverReference?->media;
    $coverMedia = $coverMedia instanceof \App\Models\Media && $coverMedia->isPublic() && $coverMedia->isImage()
        ? $coverMedia
        : null;
    $location = collect([$project->area, $project->city])->filter(fn ($value) => filled($value))->implode(', ');
    $showExcerpt = $showExcerpt ?? false;
    $summary = $showExcerpt && filled($project->short_description) ? \Illuminate\Support\Str::limit(trim(strip_tags($project->short_description)), 110) : null;

    if ($summary !== null) {
        $normalised = fn (string $value): string => \Illuminate\Support\Str::lower((string) preg_replace('/[^a-z0-9]+/i', '', $value));
        $summary = $normalised($summary) === $normalised($project->name) ? null : $summary;
    }

    // Availability rows are the source of truth when any exist: the pill
    // only shows while at least one row is Available. With no rows, the
    // two toggles decide alone (see ProjectAvailability).
    $availabilityLabel = \App\Support\Projects\ProjectAvailability::pillLabel(
        $project->availability,
        (bool) $project->is_for_sale,
        (bool) $project->is_for_rent,
    );
@endphp

<article class="group relative">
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
                sizes="(max-width: 768px) 100vw, 50vw"
                class="h-full w-full object-cover transition-transform duration-[1600ms] ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-[1.06]"
            />
        @else
            <span class="flex h-full items-center justify-center px-6 text-center text-sm font-semibold tracking-[0.22em] text-muted uppercase">
                {{ app(\App\Support\Settings\SettingsService::class)->companyName() }}
            </span>
        @endif
    </a>

    <div class="mt-5 mb-2 flex items-start justify-between gap-4">
        @if ($location !== '')
            <p class="text-[11px] leading-[1.455] font-normal tracking-[0.048em] text-ink uppercase opacity-60">{{ $location }}</p>
        @endif
        <p class="ml-auto flex shrink-0 flex-wrap items-center justify-end gap-1.5">
            <span class="inline-flex h-7 items-center rounded-full border border-line px-3.5 text-[9px] font-bold tracking-[0.16em] text-ink uppercase">{{ $project->project_status->label() }}</span>
            @if ($availabilityLabel !== null)
                <span class="inline-flex h-7 items-center rounded-full border border-brand-500 px-3.5 text-[9px] font-bold tracking-[0.16em] text-brand-600 uppercase">{{ $availabilityLabel }}</span>
            @endif
        </p>
    </div>

    <h3 class="mt-[6px] mb-2 font-display text-[clamp(28px,2.4vw,40px)] leading-none tracking-[-0.02em] text-ink uppercase">
        <a
            href="{{ $project->publicUrl() }}"
            class="transition-colors after:absolute after:inset-0 group-hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent"
        >
            {{ $project->name }}
        </a>
    </h3>

    @if ($summary)
        <p class="text-[13px] leading-[1.6] tracking-[-0.024em] text-ink opacity-[0.72]">{{ $summary }}</p>
    @endif

    <a href="{{ $project->publicUrl() }}" class="mt-[18px] inline-flex items-center gap-2.5 text-[11px] font-bold tracking-[0.048em] text-accent uppercase opacity-70 transition-opacity duration-[400ms] group-hover:opacity-100">
        View project
        <svg class="h-3.5 w-3.5 transition-transform duration-[600ms] ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12h15m0 0-6-6m6 6-6 6"/></svg>
    </a>
</article>
