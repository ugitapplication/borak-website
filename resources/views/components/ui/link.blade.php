@props([
    'href',
    'arrow' => false,
    'external' => false,
])

<a
    href="{{ $href }}"
    @if ($external) target="_blank" rel="noopener noreferrer" @endif
    {{ $attributes->class(['link-arrow' => $arrow, 'link' => ! $arrow]) }}
>{{ $slot }}@if ($external)<span class="sr-only"> (opens in a new tab)</span>@endif</a>
