@props([
    'value' => null,
    'prefix' => null,
    'suffix' => null,
    'label' => null,
    'description' => null,
])

<div {{ $attributes->class(['flex flex-col gap-1']) }}>
    <p class="font-serif text-4xl leading-none text-ink md:text-5xl">
        @if (filled($prefix))<span class="align-top text-2xl text-brass-600 md:text-3xl">{{ $prefix }}</span>@endif<span>{{ $value }}</span>@if (filled($suffix))<span class="align-top text-xl text-brass-600 md:text-2xl">{{ $suffix }}</span>@endif
    </p>

    @if (filled($label))
        <p class="text-sm font-semibold tracking-[0.08em] text-muted uppercase">{{ $label }}</p>
    @endif

    @if (filled($description))
        <p class="max-w-xs text-sm leading-6 text-muted">{{ $description }}</p>
    @endif
</div>
