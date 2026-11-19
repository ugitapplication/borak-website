@props(['items' => []])

@php($items = collect($items))

@if ($items->isNotEmpty())
    <nav aria-label="Primary" class="primary-nav">
        <x-site.navigation-tree :items="$items" variant="desktop" />
    </nav>
@endif
