@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'target' => null,
    'rel' => null,
])
@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold tracking-[0.01em] whitespace-nowrap rounded-md border transition-colors duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brass-600 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50';

    $variants = [
        'primary' => 'border-brass-700 bg-brass-600 text-white shadow-xs hover:border-brass-800 hover:bg-brass-700',
        'secondary' => 'border-ink bg-ink text-surface hover:bg-ink-soft',
        'outline' => 'border-ink/20 bg-surface text-ink hover:border-brass-600 hover:text-brass-700',
        'ghost' => 'border-transparent bg-transparent text-ink hover:bg-surface-subtle',
    ];

    $sizes = [
        'sm' => 'h-9 px-3.5 text-sm',
        'md' => 'h-11 px-5 text-sm',
        'lg' => 'h-12 px-6 text-base',
    ];

    $classes = trim($base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']));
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
    <button type="{{ $type }}" {{ $attributes->class($classes) }} disabled>{{ $slot }}</button>
@endif
