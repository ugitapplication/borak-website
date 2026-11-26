@php
    $headingWords = preg_split('/\s+/', trim((string) ($config['heading'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
@endphp

@if (filled($config['eyebrow'] ?? null))
    <p class="u-eyebrow{{ $onDark ? ' u-eyebrow--on-dark' : '' }}">{{ $config['eyebrow'] }}</p>
@endif

{{-- The heading reveals word by word from behind masks — the same
     premium motion as the company intro headline. --}}
<h2 class="mt-4 font-serif text-display font-normal text-balance {{ $onDark ? 'text-on-dark' : 'text-ink' }}" data-word-reveal>@foreach ($headingWords as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ $loop->index * 70 }}ms">{{ $word }}</span></span>@if (! $loop->last) @endif @endforeach</h2>
