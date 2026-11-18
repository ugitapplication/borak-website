@props([
    'variant' => 'neutral',
    'dot' => false,
])
@php
    $variants = [
        'neutral' => 'border-line bg-surface-subtle text-ink-soft',
        'gold' => 'border-brass-200 bg-brass-50 text-brass-800',
        'success' => 'border-emerald-800/15 bg-emerald-50 text-success',
        'warning' => 'border-amber-800/15 bg-amber-50 text-warning',
        'danger' => 'border-red-800/15 bg-red-50 text-danger',
        'info' => 'border-sky-800/15 bg-sky-50 text-info',
    ];

    $classes = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-[0.02em]', $classes]) }}>
    @if ($dot)
        <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-current"></span>
    @endif

    {{ $slot }}
</span>
