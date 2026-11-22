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

    $alt = filled($config['alt'] ?? null) ? $config['alt'] : $item?->displayAlt();
@endphp

@if ($item)
    <figure class="site-container py-6 md:py-8 {{ $alignClass }}" data-block-uuid="{{ $block->uuid }}">
        <x-ui.image
            :media="$item"
            :alt="$alt ?? ''"
            sizes="(max-width: 768px) 100vw, 1280px"
            class="inline-block max-w-full"
        />

        @if (filled($config['caption'] ?? null))
            <figcaption class="mt-3 text-sm leading-6 text-muted">{{ $config['caption'] }}</figcaption>
        @endif
    </figure>
@endif
