@php
    $backgroundClass = match ($config['background'] ?? 'none') {
        'light' => 'bg-surface-subtle',
        default => '',
    };
    $paddingClass = match ($config['padding'] ?? 'medium') {
        'small' => 'px-4 py-6 md:px-6',
        'large' => 'px-6 py-12 md:px-10 md:py-16',
        default => 'px-6 py-8 md:px-8 md:py-10',
    };
@endphp

<div class="{{ $backgroundClass }} {{ $paddingClass }}" data-block-uuid="{{ $block->uuid }}">
    {{ $children }}
</div>
