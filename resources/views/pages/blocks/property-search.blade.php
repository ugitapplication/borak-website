{{--
    Property Search (Emaar-style dark glass) — one input, fully inside
    the hero. The bar is a single keyword input that sends visitors to
    the projects listing; every other filter (type, location, size,
    status) lives on that page. Dark translucent panel (the hero's own
    dark, blurred) with a hairline light border, so the photo shows
    through — the Emaar pattern. The section has no bottom padding, so
    the next section starts flush against the hero.
--}}
<section class="hero-era-arch site-container relative z-10 -mt-16 pb-0" data-block-uuid="{{ $block->uuid }}">
    <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="search-dark-glass flex items-center gap-2 rounded-2xl p-2">
        <label for="search-{{ $block->uuid }}" class="sr-only">Search projects</label>
        <span class="flex min-w-0 flex-1 items-center gap-3 px-3">
            <svg class="h-5 w-5 shrink-0 text-on-dark/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-3.5-3.5" />
            </svg>
            <input
                id="search-{{ $block->uuid }}"
                name="search"
                type="search"
                placeholder="Search by name, area or location"
                class="min-w-0 flex-1 border-0 bg-transparent px-0 py-2.5 text-sm text-on-dark placeholder:text-on-dark/60 focus:outline-none"
            >
        </span>
        <button
            type="submit"
            class="shrink-0 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
        >
            Search
        </button>
    </form>
</section>
