{{--
    Property Search (Option A) — one input, solid, fully inside the hero.

    The bar is a single keyword input that sends visitors to the projects
    listing; every other filter (type, location, size, status) lives on
    that page. The section is pulled 64px up over the hero's bottom edge,
    so the bar sits inside the hero with the next section tight below it.
    Solid surface, no glass: the bar never pretends to be translucent.
--}}
<section class="site-container relative z-10 -mt-16 pb-6 md:pb-8" data-block-uuid="{{ $block->uuid }}">
    <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="flex items-center gap-2 rounded-2xl border border-line bg-surface p-2 shadow-[0_20px_48px_-16px_rgb(20_20_20/0.30)] focus-within:border-accent">
        <label for="search-{{ $block->uuid }}" class="sr-only">Search projects</label>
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
                class="min-w-0 flex-1 border-0 bg-transparent px-0 py-2.5 text-sm text-ink placeholder:text-muted focus:outline-none"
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
