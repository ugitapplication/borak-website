@php
    $marginClass = match ($config['spacing'] ?? 'medium') {
        'small' => 'my-4',
        'large' => 'my-16 md:my-20',
        default => 'my-8 md:my-12',
    };
@endphp

<div class="site-container" data-block-uuid="{{ $block->uuid }}">
    <hr class="border-line {{ $marginClass }}">
</div>
