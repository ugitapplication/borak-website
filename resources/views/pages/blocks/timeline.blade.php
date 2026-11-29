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
    <section class="bg-surface" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container py-16 md:py-24">
            <div class="max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance text-ink">
                    {{ $config['heading'] }}
                </h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-6 max-w-2xl text-base leading-relaxed text-muted">{{ $config['intro'] }}</p>
                @endif
            </div>

            <ol class="relative mt-12 space-y-10 pl-8 md:mt-16 md:pl-12" data-timeline>
                <span class="timeline-track" aria-hidden="true"><span class="timeline-track__fill"></span></span>

                @foreach ($items as $item)
                    <li
                        class="relative"
                        data-reveal
                        style="--reveal-delay: {{ $loop->index * 120 }}ms"
                    >
                        <span class="timeline-dot absolute -left-8 top-2 h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-surface md:-left-12" aria-hidden="true"></span>

                        <p class="font-serif text-2xl leading-none text-brand-600 md:text-3xl">{{ $item['year'] }}</p>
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
