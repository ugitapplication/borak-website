@props([
    'items' => [],
])
@php
    $crumbs = collect($items)->filter(fn (array $item): bool => filled($item['label'] ?? null))->values();
    $total = $crumbs->count();
    $shouldCollapse = $total > 3;
    $collapseId = 'breadcrumb-'.uniqid();

    // Collapsed trail: Home, an expand button, then the last two segments.
    // The middle segments stay in the markup (hidden) so the full trail is
    // one click away and never lost. The current page is always visible
    // and never truncated.
    $hiddenCrumbs = $shouldCollapse ? $crumbs->slice(1, $total - 3)->values() : collect();
    $hiddenIds = $hiddenCrumbs->keys()->map(fn (int $index): string => $collapseId.'-'.$index)->implode(' ');

    $segments = [];

    if ($shouldCollapse) {
        $segments[] = ['crumb' => $crumbs->first(), 'hidden' => false];
        foreach ($hiddenCrumbs as $index => $crumb) {
            $segments[] = ['crumb' => $crumb, 'hidden' => true, 'id' => $collapseId.'-'.$index];
        }
        $segments[] = ['ellipsis' => true];
        $segments[] = ['crumb' => $crumbs[$total - 2], 'hidden' => false];
        $segments[] = ['crumb' => $crumbs[$total - 1], 'hidden' => false];
    } else {
        foreach ($crumbs as $crumb) {
            $segments[] = ['crumb' => $crumb, 'hidden' => false];
        }
    }
@endphp

@if ($crumbs->isNotEmpty())
    <nav aria-label="Breadcrumb" {{ $attributes->class(['breadcrumb']) }}>
        <ol class="breadcrumb__list">
            @foreach ($segments as $segment)
                @php $isLast = $loop->last; @endphp

                @if (! empty($segment['ellipsis']))
                    <li class="breadcrumb__item breadcrumb__item--more">
                        <button type="button" class="breadcrumb__more" aria-expanded="false" aria-controls="{{ $hiddenIds }}" aria-label="Show all breadcrumb levels" data-breadcrumb-more>…</button>
                        <span aria-hidden="true" class="breadcrumb__separator">/</span>
                    </li>
                @else
                    @php $crumb = $segment['crumb']; @endphp

                    <li class="breadcrumb__item" @if ($segment['hidden']) id="{{ $segment['id'] }}" data-breadcrumb-hidden hidden @endif>
                        @if (! $isLast && filled($crumb['url'] ?? null))
                            <a href="{{ $crumb['url'] }}" class="breadcrumb__link">{{ $crumb['label'] }}</a>
                            <span aria-hidden="true" class="breadcrumb__separator">/</span>
                        @else
                            <span @if ($isLast) aria-current="page" @endif @class(['breadcrumb__current' => $isLast])>{{ $crumb['label'] }}</span>
                        @endif
                    </li>
                @endif
            @endforeach
        </ol>
    </nav>
@endif
