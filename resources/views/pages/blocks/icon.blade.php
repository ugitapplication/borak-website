@php
    $sizeClass = match ($config['size'] ?? 'medium') {
        'small' => 'h-4 w-4',
        'large' => 'h-10 w-10',
        default => 'h-6 w-6',
    };
    $icon = $config['icon'] ?? 'check';
@endphp

<div class="site-container py-4" data-block-uuid="{{ $block->uuid }}">
    <span class="inline-flex items-center gap-3 text-ink">
        @if ($icon === 'star')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.9 6.2 6.6.6-4.9 4.5 1.4 6.6L12 16.9 6 20.4l1.4-6.6-4.9-4.5 6.6-.6L12 2.5z" /></svg>
        @elseif ($icon === 'phone')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.25 6.75c0 8.28 6.72 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.37a1.13 1.13 0 0 0-.85-1.09l-4.42-1.11a1.13 1.13 0 0 0-1.17.42l-.97 1.29c-.28.38-.77.54-1.21.38a12.04 12.04 0 0 1-7.14-7.14c-.16-.44 0-.93.38-1.21l1.29-.97c.36-.27.53-.73.42-1.17L6.96 3.1A1.13 1.13 0 0 0 5.87 2.25H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25z" /></svg>
        @elseif ($icon === 'mail')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7.5l9 6 9-6" /></svg>
        @elseif ($icon === 'pin')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z" /><circle cx="12" cy="10" r="2.5" /></svg>
        @elseif ($icon === 'clock')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
        @elseif ($icon === 'shield')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5l8 3v6c0 5-3.5 9-8 10.5-4.5-1.5-8-5.5-8-10.5v-6l8-3z" /><path d="M9 12l2 2 4-4" /></svg>
        @elseif ($icon === 'leaf')
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19C5 9 11 4 20 4c0 9-5 15-15 15z" /><path d="M5 19c3-6 7-9 11-11" /></svg>
        @else
            <svg class="{{ $sizeClass }} shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
        @endif

        @if (filled($config['label'] ?? null))
            <span class="text-base leading-7">{{ $config['label'] }}</span>
        @endif
    </span>
</div>
