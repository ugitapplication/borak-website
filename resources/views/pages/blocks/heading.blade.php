@php
    $alignClass = match ($config['align'] ?? 'left') {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
@endphp

<div class="site-container py-6 md:py-8" data-block-uuid="{{ $block->uuid }}">
    @if (($config['level'] ?? 'h2') === 'h3')
        <h3 class="font-serif text-2xl leading-snug font-normal text-balance text-ink md:text-3xl {{ $alignClass }}">{{ $config['text'] }}</h3>
    @elseif (($config['level'] ?? 'h2') === 'h4')
        <h4 class="text-xl leading-snug font-semibold text-ink md:text-2xl {{ $alignClass }}">{{ $config['text'] }}</h4>
    @else
        <h2 data-reveal="blur" class="font-serif text-display leading-tight font-normal text-balance text-ink {{ $alignClass }}">{{ $config['text'] }}</h2>
    @endif
</div>
