@props([
    'items',
    'depth' => 0,
    'variant' => 'desktop',
])

@php
    $items = collect($items);
    $isRoot = $depth === 0;

    $listClasses = match ($variant) {
        'footer' => $isRoot ? 'space-y-2' : 'mt-1 space-y-1 border-l border-line pl-3',
        'mobile' => $isRoot ? 'flex flex-col' : 'mt-1 flex flex-col border-l border-line pl-4',
        default => $isRoot
            ? 'flex items-center gap-8'
            : 'site-submenu absolute z-30 min-w-56 border border-line bg-surface py-2 shadow-sm '.($depth === 1 ? 'left-0 top-full' : 'left-full top-0'),
    };
@endphp

@if ($items->isNotEmpty())
    <ul class="{{ $listClasses }}">
        @foreach ($items as $item)
            @php
                $hasChildren = $item->children->isNotEmpty();
                $isCurrent = $item->isCurrent();
                $opensInNewTab = $item->opensInNewTab();

                $linkClasses = match ($variant) {
                    'footer' => 'text-sm transition-colors hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '.($isRoot ? 'text-ink' : 'text-muted'),
                    'mobile' => 'flex items-center justify-between gap-3 border-b border-line transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '.($isRoot ? 'py-3 text-base font-medium' : 'py-2 text-[0.95rem]').' '.($isCurrent ? 'text-accent' : 'text-ink hover:text-accent'),
                    default => $isRoot
                        ? 'inline-flex items-center gap-1.5 border-b-2 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent '.($isCurrent ? 'border-accent text-ink' : 'border-transparent text-muted hover:border-line hover:text-ink')
                        : 'flex items-center justify-between gap-4 whitespace-nowrap px-4 py-2 text-sm transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-accent '.($isCurrent ? 'text-accent' : 'text-ink'),
                };
            @endphp

            <li @class(['relative site-menu-item' => $variant === 'desktop'])>
                <a
                    href="{{ $item->resolvedUrl() }}"
                    @if ($isCurrent) aria-current="page" @endif
                    @if ($opensInNewTab) target="_blank" rel="noopener noreferrer" @endif
                    class="{{ $linkClasses }}"
                >
                    <span>{{ $item->label }}</span>

                    @if ($hasChildren && $variant === 'desktop')
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                        </svg>
                    @endif

                    @if ($opensInNewTab)
                        <span class="sr-only"> (opens in a new tab)</span>
                    @endif
                </a>

                @if ($hasChildren)
                    <x-site.navigation-tree
                        :items="$item->children"
                        :depth="$depth + 1"
                        :variant="$variant"
                    />
                @endif
            </li>
        @endforeach
    </ul>
@endif
