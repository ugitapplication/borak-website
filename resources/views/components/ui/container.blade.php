@props([
    'tag' => 'div',
    'width' => 'default',
])
@php
    $widths = [
        'default' => 'site-container',
        'wide' => 'site-container site-container-wide',
        'narrow' => 'site-container site-container-narrow',
    ];

    $classes = $widths[$width] ?? $widths['default'];
@endphp

<{{ $tag }} {{ $attributes->class($classes) }}>
    {{ $slot }}
</{{ $tag }}>
