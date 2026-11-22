@php
    $gridClass = match ((int) ($config['columns'] ?? 2)) {
        3 => 'md:grid-cols-3',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'md:grid-cols-2',
    };
    $gapClass = match ($config['gap'] ?? 'medium') {
        'small' => 'gap-4',
        'large' => 'gap-10 md:gap-12',
        default => 'gap-6 md:gap-8',
    };
@endphp

<div class="site-container py-6 md:py-8" data-block-uuid="{{ $block->uuid }}">
    <div class="grid {{ $gridClass }} {{ $gapClass }}">
        {{ $children }}
    </div>
</div>
