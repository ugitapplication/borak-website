@php
    $count = count($config['items']);
    $gridClass = (int) $config['columns'] === 2
        ? 'sm:grid-cols-2'
        : 'sm:grid-cols-2 lg:grid-cols-3';
@endphp

<section class="site-container py-16 md:py-24" data-block-uuid="{{ $block->uuid }}">
    <div class="max-w-3xl">
        @if (filled($config['eyebrow'] ?? null))
            <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
        @endif

        <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink">
            {{ $config['heading'] }}
        </h2>

        @if (filled($config['intro'] ?? null))
            <p class="mt-4 max-w-2xl text-lede leading-relaxed text-muted">{{ $config['intro'] }}</p>
        @endif
    </div>

    <ol class="mt-12 grid gap-x-10 gap-y-12 {{ $gridClass }}">
        @foreach ($config['items'] as $index => $item)
            <li class="border-t border-line pt-6">
                <span class="font-serif text-sm text-brass-600">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-3 text-lg font-semibold leading-snug text-ink">{{ $item['title'] }}</h3>

                @if (filled($item['description'] ?? null))
                    <p class="mt-2 text-sm leading-6 text-muted">{{ $item['description'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
