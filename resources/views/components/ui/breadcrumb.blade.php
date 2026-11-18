@props([
    'items' => [],
])
@php
    $crumbs = collect($items)->filter(fn (array $item): bool => filled($item['label'] ?? null))->values();
@endphp

@if ($crumbs->isNotEmpty())
    <nav aria-label="Breadcrumb" {{ $attributes }}>
        <ol class="flex flex-wrap items-center gap-2 text-sm text-muted">
            @foreach ($crumbs as $crumb)
                @php $isLast = $loop->last; @endphp

                <li class="flex items-center gap-2">
                    @if (! $isLast && filled($crumb['url'] ?? null))
                        <a href="{{ $crumb['url'] }}" class="transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brass-600">{{ $crumb['label'] }}</a>
                        <span aria-hidden="true" class="text-line">/</span>
                    @else
                        <span aria-current="page" class="font-medium text-ink">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
