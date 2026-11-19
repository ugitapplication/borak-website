@props([
    'as' => 'h2',
    'eyebrow' => null,
    'title' => null,
    'intro' => null,
    'align' => 'left',
])

<div {{ $attributes->class(['section-heading', 'section-heading--center' => $align === 'center']) }}>
    @if (filled($eyebrow))
        <p class="kicker">{{ $eyebrow }}</p>
    @endif

    <{{ $as }} class="section-heading__title">{{ filled($title) ? $title : $slot }}</{{ $as }}>

    @if (filled($intro))
        <p class="section-heading__intro">{{ $intro }}</p>
    @endif
</div>
