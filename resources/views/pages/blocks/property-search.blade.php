@php
    use App\Models\ProjectCategory;
    use App\Support\Projects\ProjectFilterService;
    use Illuminate\Database\Eloquent\Builder;

    $categories = ProjectCategory::query()
        ->active()
        ->whereHas('projects', static fn (Builder $query): Builder => $query->published())
        ->ordered()
        ->get();
    $sizeOptions = ProjectFilterService::sizeOptions();
    $statusOptions = ProjectFilterService::statusOptions();
@endphp

<section class="site-container py-8 md:py-12" data-block-uuid="{{ $block->uuid }}">
    @if (filled($config['eyebrow'] ?? null))
        <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
    @endif

    @if (filled($config['heading'] ?? null))
        <h2 class="mt-3 font-serif text-display font-normal text-balance text-ink">{{ $config['heading'] }}</h2>
    @endif

    <form method="GET" action="{{ route('projects.index') }}" role="search" aria-label="Search projects" class="mt-6 grid gap-4 border border-line bg-surface-subtle p-4 sm:grid-cols-2 lg:grid-cols-5 md:p-6">
        <div>
            <label for="search-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Search</label>
            <input
                id="search-{{ $block->uuid }}"
                name="search"
                type="search"
                placeholder="Name, address or area"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div>
            <label for="category-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Type</label>
            <select
                id="category-{{ $block->uuid }}"
                name="category"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <option value="">All types</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="location-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Location</label>
            <input
                id="location-{{ $block->uuid }}"
                name="location"
                type="text"
                placeholder="Area or city"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div>
            <label for="size-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Land size</label>
            <select
                id="size-{{ $block->uuid }}"
                name="size"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <option value="">Any size</option>
                @foreach ($sizeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Status</label>
            <select
                id="status-{{ $block->uuid }}"
                name="status"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <option value="">All statuses</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end sm:col-span-2 lg:col-span-5">
            <button
                type="submit"
                class="inline-flex items-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                Search projects
            </button>
        </div>
    </form>
</section>
