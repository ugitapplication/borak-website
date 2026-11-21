@php
    use App\Models\Media;
    use App\Support\Media\MediaUrlResolver;
    use App\Support\Pages\PageContentRenderer;

    $tone = $config['tone'] ?? 'default';
    $onDark = $tone === 'dark';
    $sectionClass = match ($tone) {
        'subtle' => 'bg-surface-subtle border-y border-line',
        'dark' => 'bg-surface-dark text-on-dark',
        default => 'bg-surface',
    };

    $image = null;

    if (filled($config['media_id'] ?? null)) {
        $image = Media::query()
            ->whereKey((int) $config['media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $imageUrl = $image ? app(MediaUrlResolver::class)->url($image, 'medium') : null;
    $imageFirst = ($config['media_position'] ?? 'right') === 'left';
    $body = PageContentRenderer::sanitizer()->sanitize((string) $config['body']);
@endphp

<section class="{{ $sectionClass }}" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-16 md:py-24">
        @if ($imageUrl !== null)
            <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="{{ $imageFirst ? 'lg:order-1' : 'lg:order-2' }}">
                    <figure class="media-frame {{ $onDark ? 'border-white/15 bg-white/5' : '' }}">
                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $image->alt_text ?: $image->title }}"
                            width="{{ $image->width }}"
                            height="{{ $image->height }}"
                            loading="lazy"
                            decoding="async"
                        >
                    </figure>
                </div>

                <div class="{{ $imageFirst ? 'lg:order-2' : 'lg:order-1' }}">
                    @include('pages.blocks.partials.editorial-copy', [
                        'config' => $config,
                        'body' => $body,
                        'onDark' => $onDark,
                    ])
                </div>
            </div>
        @else
            <div class="max-w-3xl">
                @include('pages.blocks.partials.editorial-copy', [
                    'config' => $config,
                    'body' => $body,
                    'onDark' => $onDark,
                ])
            </div>
        @endif
    </div>
</section>
