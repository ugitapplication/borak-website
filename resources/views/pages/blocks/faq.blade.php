@php
    $faqJson = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($config['items'])->map(fn (array $item): array => [
            '@type' => 'Question',
            'name' => (string) ($item['question'] ?? ''),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => (string) ($item['answer'] ?? ''),
            ],
        ])->values()->all(),
    ];
@endphp

<section class="site-container py-8 md:py-12" data-block-uuid="{{ $block->uuid }}">
    @if (filled($config['heading'] ?? null))
        <h2 data-reveal="blur" class="font-serif text-display font-normal text-balance text-ink">{{ $config['heading'] }}</h2>
    @endif

    <div class="mt-6 max-w-3xl divide-y divide-line border-y border-line">
        @foreach ($config['items'] as $item)
            <details class="group py-5">
                <summary class="cursor-pointer text-lg font-semibold leading-snug text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $item['question'] }}</summary>
                <p class="mt-3 text-base leading-7 text-muted">{{ $item['answer'] }}</p>
            </details>
        @endforeach
    </div>

    <script type="application/ld+json">@json($faqJson)</script>
</section>
