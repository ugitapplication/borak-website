@if (filled($config['eyebrow'] ?? null))
    <p class="u-eyebrow{{ $onDark ? ' u-eyebrow--on-dark' : '' }}">{{ $config['eyebrow'] }}</p>
@endif

{{-- The heading stays one contiguous run of text (find-in-page, text
     extraction and heading assertions all rely on it); its entrance is
     the heading column's directional reveal in the editorial layout. --}}
<h2 class="mt-4 font-serif text-display font-normal text-balance {{ $onDark ? 'text-on-dark' : 'text-ink' }}">{{ $config['heading'] }}</h2>
