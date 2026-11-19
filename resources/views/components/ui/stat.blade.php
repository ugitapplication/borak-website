@props([
    'value' => null,
    'prefix' => null,
    'suffix' => null,
    'label' => null,
    'description' => null,
])

<div {{ $attributes->class(['stat']) }}>
    <p class="stat__value">
        @if (filled($prefix))<span class="stat__prefix">{{ $prefix }}</span>@endif<span>{{ $value }}</span>@if (filled($suffix))<span class="stat__suffix">{{ $suffix }}</span>@endif
    </p>

    @if (filled($label))
        <p class="stat__label">{{ $label }}</p>
    @endif

    @if (filled($description))
        <p class="stat__description">{{ $description }}</p>
    @endif
</div>
