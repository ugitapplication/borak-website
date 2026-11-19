@props([
    'variant' => 'neutral',
    'dot' => false,
])

<span {{ $attributes->class(['badge', 'badge--'.$variant => $variant !== 'neutral']) }}>
    @if ($dot)
        <span aria-hidden="true" class="badge__dot"></span>
    @endif

    {{ $slot }}
</span>
