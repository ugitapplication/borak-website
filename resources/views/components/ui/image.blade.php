@props([
    'src' => null,
    'alt' => '',
    'aspect' => 'auto',
    'loading' => 'lazy',
    'sizes' => null,
])
@php
    $aspects = [
        'auto' => '',
        'square' => 'aspect-square',
        'landscape' => 'aspect-[4/3]',
        'portrait' => 'aspect-[3/4]',
        'video' => 'aspect-video',
        'wide' => 'aspect-[21/9]',
    ];

    $aspectClass = $aspects[$aspect] ?? '';
@endphp

<img
    src="{{ $src }}"
    alt="{{ $alt }}"
    loading="{{ $loading }}"
    decoding="async"
    @if (filled($sizes)) sizes="{{ $sizes }}" @endif
    {{ $attributes->class(['h-full w-full object-cover', $aspectClass]) }}
>
