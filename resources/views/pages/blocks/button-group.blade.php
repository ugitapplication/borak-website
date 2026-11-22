@php
    $alignClass = match ($config['align'] ?? 'left') {
        'center' => 'justify-center',
        'right' => 'justify-end',
        default => 'justify-start',
    };
@endphp

<div class="site-container py-4" data-block-uuid="{{ $block->uuid }}">
    <div class="flex flex-wrap gap-3 {{ $alignClass }}">
        @foreach ($config['buttons'] as $index => $button)
            @if ($index === 0)
                <a href="{{ $button['url'] }}" class="inline-flex items-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $button['label'] }}</a>
            @else
                <a href="{{ $button['url'] }}" class="inline-flex items-center gap-2 border border-accent bg-transparent px-5 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-accent hover:text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $button['label'] }}</a>
            @endif
        @endforeach
    </div>
</div>
