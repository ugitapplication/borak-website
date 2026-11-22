@php
    $alignClass = match ($config['align'] ?? null) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
@endphp

<div class="min-w-0 {{ $alignClass }}" data-block-uuid="{{ $block->uuid }}">
    {{ $children }}
</div>
