@props([
    'title' => null,
    'text' => null,
])

<div {{ $attributes->class(['empty-state']) }}>
    @if (filled($title))
        <p class="empty-state__title">{{ $title }}</p>
    @endif

    @if (filled($text))
        <p class="empty-state__text">{{ $text }}</p>
    @elseif (! $slot->isEmpty())
        <div class="empty-state__text">{{ $slot }}</div>
    @endif

    @isset($actions)
        <div class="empty-state__actions">{{ $actions }}</div>
    @endisset
</div>
