{{--
    Property Search — slim ERA strip (restyled Phase 3).

    The bar is a single keyword input that sends visitors to the
    projects listing; every other filter (type, location, size,
    status) lives on that page. It sits directly under the hero, so
    it keeps the -mt-16 overlap — but it is a slim strip now, not dark
    glass inside the hero. Navy field since 2026-12-05 (the reference
    template: the Benefits dome rises over a navy --brand field, so
    the strip carries --color-era-navy-deep (#0e2856, same as the menu
    overlay) and the sky dome below reads against it — pale dome on
    deep navy, not cream on white). The
    white pill still holds the form: one bordered pill row, dark text
    inside it, the blue Search button unchanged. Flat-topped since
    2026-12-05: the arched panel read as a fixed white dome, so the
    arch went — the intro dome below carries the ERA arch. Spacing
    since 2026-12-05: pb-40, so the navy below the pill (160px minus
    the intro's 120px overlap = 40px) matches the 40px above it
    (pt-10); and the -mt-16 overlap is desktop-only (lg:-mt-16) —
    on mobile the hero is unpinned and the overlap covered the
    EXPLORE circle, so the strip starts below the hero there.
    Behaviour is unchanged: a GET to the projects listing with the
    `search` field that ProjectFilterService reads.
--}}
<section class="relative z-10 mt-0 bg-era-navy-deep pb-40 pt-10 text-surface lg:-mt-16" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container">
    <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="flex items-center gap-2 rounded-full border border-line bg-surface px-2 py-2 shadow-[0_2px_16px_rgba(23,35,59,0.06)]">
        <label for="search-{{ $block->uuid }}" class="sr-only">Search projects</label>
        <span class="hidden shrink-0 items-center gap-2 px-3 text-sm font-semibold tracking-[0.08em] text-ink uppercase sm:flex">
            Find your home
        </span>
        <span class="flex min-w-0 flex-1 items-center gap-3 px-3">
            <svg class="h-5 w-5 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-3.5-3.5" />
            </svg>
            <input
                id="search-{{ $block->uuid }}"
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
    </div>
</section>
