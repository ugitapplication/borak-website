@php
    $count = count($config['items']);
    // Static class names only — Tailwind cannot see dynamic interpolations.
    $gridClass = match (true) {
        $count <= 2 => 'lg:grid-cols-2',
        $count === 3 => 'lg:grid-cols-3',
        default => 'lg:grid-cols-4',
    };
@endphp

<section class="border-y border-line bg-surface-subtle" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-12 md:py-16">
        <dl class="grid gap-8 sm:grid-cols-2 {{ $gridClass }}">
            @foreach ($config['items'] as $item)
                <div class="flex flex-col gap-1.5">
                    <dt class="order-2 text-sm font-semibold tracking-[0.08em] text-muted uppercase">{{ $item['label'] }}</dt>
                    <dd class="order-1 font-serif text-4xl leading-none text-ink">{{ $item['value'] }}</dd>
                    @if (filled($item['description'] ?? null))
                        <dd class="order-3 max-w-xs text-sm leading-6 text-muted">{{ $item['description'] }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    </div>
</section>
