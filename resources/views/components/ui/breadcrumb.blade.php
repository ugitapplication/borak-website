@props([
    'items' => [],
])
@php
    $crumbs = collect($items)->filter(fn (array $item): bool => filled($item['label'] ?? null))->values();
@endphp

@if ($crumbs->isNotEmpty())
    <nav aria-label="Breadcrumb" {{ $attributes->class(['breadcrumb']) }}>
        <ol class="breadcrumb__list">
            @foreach ($crumbs as $crumb)
                @php $isLast = $loop->last; @endphp

                <li class="breadcrumb__item">
                    @if (! $isLast && filled($crumb['url'] ?? null))
                        <a href="{{ $crumb['url'] }}" class="breadcrumb__link">{{ $crumb['label'] }}</a>
                        <span aria-hidden="true" class="breadcrumb__separator">/</span>
                    @else
                        <span @if ($isLast) aria-current="page" @endif @class(['breadcrumb__current' => $isLast])>{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
