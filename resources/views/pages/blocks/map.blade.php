@php
    $mapSrc = 'https://www.google.com/maps?q='.urlencode((string) $config['address']).'&z='.(int) $config['zoom'].'&output=embed';
@endphp

<div class="site-container py-6 md:py-8" data-block-uuid="{{ $block->uuid }}">
    <div class="overflow-hidden border border-line">
        <iframe
            src="{{ $mapSrc }}"
            title="Map for {{ $config['address'] }}"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            class="block h-80 w-full border-0 md:h-96"
        ></iframe>
    </div>

    <p class="mt-3 text-sm leading-6 text-muted">
        {{ $config['address'] }} &middot; Map data by Google
    </p>
</div>
