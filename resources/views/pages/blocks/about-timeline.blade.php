{{--
    About — ERA timeline. Our Journey: the company's verified
    milestones as a vertical timeline.

    The signature motion: the progress line is scroll-linked, not
    pinned. JavaScript writes --journey-p (0→1) as the section travels
    through the viewport and the fill grows with it; without JS (or
    under reduced motion) the line is fully drawn. Each year marker
    reveals in turn as it enters the viewport, on the shared
    data-reveal observer.
--}}
@php
    use App\Models\CompanyProfile;

    $items = [];

    foreach ((array) ($config['items'] ?? []) as $item) {
        if (! is_array($item)) {
            continue;
        }

        $year = trim((string) ($item['year'] ?? ''));
        $title = trim((string) ($item['title'] ?? ''));

        if ($year === '' || $title === '') {
            continue;
        }

        $description = trim((string) ($item['description'] ?? ''));

        $items[] = [
            'year' => $year,
            'title' => $title,
            'description' => $description === '' ? null : $description,
        ];
    }

    if ($items === []) {
        $items = CompanyProfile::query()->first()?->normalizedMilestones() ?? [];
    }
@endphp

@if ($items !== [])
    <section class="bg-surface" data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow" data-reveal>{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">{{ $config['heading'] }}</h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-6 max-w-2xl text-base leading-relaxed text-muted" data-reveal style="--reveal-delay: 140ms">{{ $config['intro'] }}</p>
                @endif
            </div>

            <ol class="relative mt-12 space-y-10 pl-8 md:mt-16 md:pl-12" data-journey>
                <span class="journey-track" aria-hidden="true"><span class="journey-track__fill"></span></span>

                @foreach ($items as $item)
                    <li
                        class="relative"
                        data-reveal
                        style="--reveal-delay: {{ $loop->index * 120 }}ms"
                    >
                        <span class="timeline-dot absolute -left-8 top-2 h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-surface md:-left-12" aria-hidden="true"></span>

                        <p class="font-serif text-3xl leading-none text-brand-600 md:text-4xl">{{ $item['year'] }}</p>
                        <h3 class="mt-2 text-lg font-semibold text-ink">{{ $item['title'] }}</h3>

                        @if ($item['description'] !== null)
                            <p class="mt-1 max-w-2xl text-base leading-relaxed text-muted">{{ $item['description'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
