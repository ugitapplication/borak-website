@php
    $variantClass = match ($config['variant'] ?? 'primary') {
        'secondary' => 'border border-line bg-surface-subtle text-ink hover:border-accent hover:text-accent',
        'outline' => 'border border-accent bg-transparent text-accent hover:bg-accent hover:text-surface',
        default => 'border border-accent bg-accent text-surface hover:bg-transparent hover:text-accent',
    };
    $alignClass = match ($config['align'] ?? 'left') {
        'center' => 'justify-center text-center',
        'right' => 'justify-end text-right',
        default => 'justify-start text-left',
    };
@endphp

<div class="site-container py-4" data-block-uuid="{{ $block->uuid }}">
    <div class="flex {{ $alignClass }}">
        <a href="{{ $config['url'] }}" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent {{ $variantClass }}">{{ $config['label'] }}</a>
    </div>
</div>
