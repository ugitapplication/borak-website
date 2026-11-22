@php
    $backgroundClass = match ($config['background'] ?? 'none') {
        'light' => 'bg-surface-subtle',
        'dark' => 'bg-surface-dark text-on-dark',
        default => '',
    };
    $paddingClass = match ($config['padding'] ?? 'medium') {
        'small' => 'py-8 md:py-10',
        'large' => 'py-20 md:py-28',
        default => 'py-12 md:py-16',
    };
@endphp

<section @if (filled($config['anchor_id'] ?? null)) id="{{ $config['anchor_id'] }}" @endif class="{{ $backgroundClass }} {{ $paddingClass }}" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container">
        {{ $children }}
    </div>
</section>
