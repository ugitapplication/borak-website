@props([
    'href',
    'title' => null,
    'meta' => null,
    'external' => false,
])

<li {{ $attributes->class(['document-row']) }}>
    <a
        href="{{ $href }}"
        @if ($external) target="_blank" rel="noopener noreferrer" @endif
        class="document-row__link"
    >
        {{ filled($title) ? $title : $slot }}@if ($external)<span class="sr-only"> (opens in a new tab)</span>@endif
    </a>

    @if (filled($meta))
        <span class="document-row__meta">{{ $meta }}</span>
    @endif
</li>
