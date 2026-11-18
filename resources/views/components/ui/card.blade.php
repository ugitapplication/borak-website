@props([
    'tag' => 'article',
    'padded' => true,
    'interactive' => false,
])

<{{ $tag }}
    {{ $attributes->class([
        'rounded-lg border border-line bg-surface shadow-xs',
        'u-lift' => $interactive,
        'p-6 md:p-8' => $padded,
    ]) }}
>
    {{ $slot }}
</{{ $tag }}>
