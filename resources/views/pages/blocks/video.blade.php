@php
    use App\Models\Media;

    $url = (string) ($config['url'] ?? '');
    $embedUrl = null;

    if (preg_match('#youtu\.be/([\w\-]+)#', $url, $matches)) {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/'.$matches[1];
    } elseif (preg_match('#youtube\.com/watch\?v=([\w\-]+)#', $url, $matches)) {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/'.$matches[1];
    } elseif (preg_match('#vimeo\.com/(\d+)#', $url, $matches)) {
        $embedUrl = 'https://player.vimeo.com/video/'.$matches[1];
    }

    $poster = null;

    if (filled($config['poster_media_id'] ?? null)) {
        $poster = Media::query()
            ->whereKey((int) $config['poster_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $posterUrl = $poster ? app(\App\Support\Media\MediaUrlResolver::class)->url($poster, 'medium') : null;
    $title = filled($config['title'] ?? null) ? $config['title'] : 'Video';
@endphp

@if ($embedUrl)
    <div class="site-container py-6 md:py-8" data-block-uuid="{{ $block->uuid }}">
        <div class="relative aspect-video w-full overflow-hidden bg-surface-subtle">
            @if ($posterUrl)
                <img
                    src="{{ $posterUrl }}"
                    alt=""
                    aria-hidden="true"
                    width="{{ $poster->width }}"
                    height="{{ $poster->height }}"
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 h-full w-full object-cover"
                >
            @endif

            <iframe
                src="{{ $embedUrl }}"
                title="{{ $title }}"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
                class="absolute inset-0 h-full w-full border-0"
            ></iframe>
        </div>
    </div>
@endif
