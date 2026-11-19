@props([
    'tag' => 'article',
    'padded' => true,
    'interactive' => false,
])

<{{ $tag }}
    {{ $attributes->class([
        'card',
        'card--padded' => $padded,
        'card--interactive' => $interactive,
    ]) }}
>
    {{ $slot }}
</{{ $tag }}>
