@props([
    'as' => 'h2',
    'eyebrow' => null,
    'title' => null,
    'intro' => null,
    'align' => 'left',
])
@php
    $alignment = $align === 'center' ? 'items-center text-center' : 'items-start text-left';
@endphp

<div {{ $attributes->class(['flex flex-col gap-4', $alignment]) }}>
    @if (filled($eyebrow))
        <p class="u-eyebrow">{{ $eyebrow }}</p>
    @endif

    @if (filled($title))
        <{{ $as }} class="font-serif text-display font-normal text-ink text-balance">{{ $title }}</{{ $as }}>
    @else
        <{{ $as }} class="font-serif text-display font-normal text-ink text-balance">{{ $slot }}</{{ $as }}>
    @endif

    @if (filled($intro))
        <p class="max-w-2xl text-lg leading-7 text-muted">{{ $intro }}</p>
    @endif
</div>
