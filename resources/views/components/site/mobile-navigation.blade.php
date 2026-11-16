@props(['items' => []])

@php($items = collect($items))

@if ($items->isNotEmpty())
    <div id="site-mobile-navigation" class="border-t border-line bg-surface md:hidden" hidden>
        <nav aria-label="Mobile" class="site-container py-4">
            <x-site.navigation-tree :items="$items" variant="mobile" />
        </nav>
    </div>
@endif
