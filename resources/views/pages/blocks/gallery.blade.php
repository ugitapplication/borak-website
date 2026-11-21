@php
    use App\Models\Media;

    $columns = (int) $config['columns'];
    // Static class names only — Tailwind cannot see dynamic interpolations.
    $gridClass = match ($columns) {
        2 => 'sm:grid-cols-2',
        4 => 'sm:grid-cols-2 md:grid-cols-4',
        default => 'sm:grid-cols-2 md:grid-cols-3',
    };

    $aspectClass = match ($config['aspect'] ?? 'landscape') {
        'square' => 'aspect-square',
        'portrait' => 'aspect-[3/4]',
        default => 'aspect-[4/3]',
    };

    $ids = collect((array) $config['images'])
        ->filter(fn (mixed $row): bool => is_array($row))
        ->map(fn (array $row): int => (int) ($row['media_id'] ?? 0))
        ->filter(fn (int $id): bool => $id > 0)
        ->values();

    $media = Media::query()
        ->whereIn('id', $ids)
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->get()
        ->keyBy('id');

    $resolver = app(\App\Support\Media\MediaUrlResolver::class);
@endphp

@if ($ids->isNotEmpty())
    <section class="site-container py-12 md:py-16" data-block-uuid="{{ $block->uuid }}">
        <div class="grid gap-4 {{ $gridClass }}">
            @foreach ($ids as $id)
                @php $item = $media->get($id); @endphp

                @if ($item)
                    <figure class="overflow-hidden border border-line bg-surface-subtle {{ $aspectClass }}">
                        <img
                            src="{{ $resolver->url($item, 'medium') }}"
                            alt="{{ $item->alt_text ?: ($item->title ?: $item->original_name) }}"
                            width="{{ $item->width }}"
                            height="{{ $item->height }}"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover"
                        >
                    </figure>
                @endif
            @endforeach
        </div>
    </section>
@endif
