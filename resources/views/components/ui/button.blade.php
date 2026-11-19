@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'block' => false,
    'target' => null,
    'rel' => null,
])
@php
    $classes = collect([
        'btn',
        'btn--'.$variant,
        'btn--'.$size,
        'btn--block' => $block,
    ])->filter()->implode(' ');
@endphp

@if (filled($href) && ! $disabled)
    <a
        href="{{ $href }}"
        @if (filled($target)) target="{{ $target }}" @endif
        @if (filled($rel)) rel="{{ $rel }}" @endif
        {{ $attributes->class($classes) }}
    >{{ $slot }}</a>
@elseif ($disabled)
    <span aria-disabled="true" {{ $attributes->class($classes) }}>{{ $slot }}</span>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} @disabled($disabled)>{{ $slot }}</button>
@endif
