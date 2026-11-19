@props([
    'variant' => 'info',
    'title' => null,
])

<div {{ $attributes->class(['alert', 'alert--'.$variant]) }} role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
    <div class="alert__body">
        @if (filled($title))
            <p class="alert__title">{{ $title }}</p>
        @endif

        <div class="alert__text">{{ $slot }}</div>
    </div>
</div>
