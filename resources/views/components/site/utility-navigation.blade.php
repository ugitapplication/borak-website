@props([
    'phone' => null,
    'email' => null,
])

@php
    $links = collect(config('site.utility_navigation', []))
        ->filter(fn (mixed $entry): bool => is_array($entry) && filled($entry['route'] ?? null) && filled($entry['label'] ?? null))
        ->filter(fn (array $entry): bool => Route::has($entry['route']))
        ->values();

    $hasContact = filled($phone) || filled($email);
@endphp

@if ($links->isNotEmpty() || $hasContact)
    <nav aria-label="Utility" {{ $attributes->class(['utility-nav']) }}>
        @if ($links->isNotEmpty())
            <ul class="utility-nav__list">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ route($link['route']) }}" class="utility-nav__link">{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($hasContact)
            <div class="utility-contact">
                @if (filled($phone))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
                @endif

                @if (filled($email))
                    <a href="mailto:{{ $email }}">{{ $email }}</a>
                @endif
            </div>
        @endif
    </nav>
@endif
