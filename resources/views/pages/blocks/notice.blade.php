@php
    $tone = $config['tone'] ?? 'brass';
    $classes = match ($tone) {
        'info' => 'border-info/25 bg-info/5 text-ink',
        'dark' => 'border-white/15 bg-surface-dark text-on-dark',
        default => 'border-brass-200 bg-brass-50 text-ink',
    };
    $eyebrowClass = $tone === 'dark' ? 'u-eyebrow u-eyebrow--on-dark' : 'u-eyebrow';
@endphp

<section class="site-container py-12 md:py-16" data-block-uuid="{{ $block->uuid }}">
    <div class="border px-6 py-10 md:px-12 md:py-12 {{ $classes }}">
        <div class="flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
            <div class="max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="{{ $eyebrowClass }}">{{ $config['eyebrow'] }}</p>
                @endif

                <p class="mt-3 whitespace-pre-line font-serif text-2xl leading-snug md:text-3xl">
                    {{ $config['body'] }}
                </p>
            </div>

            @if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
                <x-ui.button :href="$config['cta_url']" variant="outline" size="md" class="shrink-0">
                    {{ $config['cta_label'] }}
                </x-ui.button>
            @endif
        </div>
    </div>
</section>
