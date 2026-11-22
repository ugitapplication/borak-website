@php
    use App\Models\Media;

    $alignClass = match ($config['align'] ?? 'center') {
        'left' => 'text-left',
        'right' => 'text-right',
        default => 'text-center',
    };

    $item = Media::query()
        ->whereKey((int) $config['media_id'])
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();

    $resolver = app(\App\Support\Media\MediaUrlResolver::class);
    $alt = filled($config['alt'] ?? null) ? $config['alt'] : ($item?->alt_text ?: ($item?->title ?: $item?->original_name));
@endphp

@if ($item)
    <figure class="site-container py-6 md:py-8 {{ $alignClass }}" data-block-uuid="{{ $block->uuid }}">
        <img
            src="{{ $resolver->url($item, 'medium') }}"
            alt="{{ $alt }}"
            width="{{ $item->width }}"
            height="{{ $item->height }}"
            loading="lazy"
            decoding="async"
            class="inline-block max-w-full"
        >

        @if (filled($config['caption'] ?? null))
            <figcaption class="mt-3 text-sm leading-6 text-muted">{{ $config['caption'] }}</figcaption>
        @endif
    </figure>
@endif
