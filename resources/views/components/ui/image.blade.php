@props([
    'media' => null,
    'src' => null,
    'alt' => null,
    'aspect' => 'auto',
    'loading' => 'lazy',
    'sizes' => null,
    'width' => null,
    'height' => null,
    'fetchpriority' => null,
    'placeholder' => true,
    'fit' => 'cover',
    'variant' => 'medium',
])
@php
    use App\Models\Media;

    $aspects = [
        'auto' => '',
        'square' => 'aspect-square',
        'landscape' => 'aspect-[4/3]',
        'portrait' => 'aspect-[3/4]',
        'video' => 'aspect-video',
        'wide' => 'aspect-[21/9]',
    ];

    $aspectClass = $aspects[$aspect] ?? '';

    $resolver = app(\App\Support\Media\MediaUrlResolver::class);

    // A Media record is the preferred input: src, srcset, dimensions and
    // alt all derive from it, so no view assembles image URLs by hand.
    $srcset = null;
    $avifSrcset = null;
    $webpSrcset = null;
    $placeholderUrl = null;

    // fit="contain" is for logos and graphics: the whole artwork stays
    // visible, never cropped. The blurred placeholder is a photograph
    // treatment — it must never sit behind a transparent image (it
    // shows through the transparent pixels as a smeared box) or behind
    // a contained one (it fills the letterbox bands the same way).
    $isContain = $fit === 'contain';
    $fitClass = $isContain ? 'h-auto w-full object-contain' : 'h-full w-full object-cover';

    // variant="original" serves the uploaded file itself, with no
    // resized variant anywhere in the chain: the homepage hero must
    // never lose quality to a downscale. Every other caller keeps the
    // medium variant and its responsive srcset.
    $isOriginal = $variant === 'original';

    if ($media instanceof Media && $media->isImage()) {
        $src ??= $resolver->url($media, $isOriginal ? 'original' : 'medium');
        $srcset = $isOriginal ? null : $resolver->srcset($media);
        $avifSrcset = $isOriginal ? null : $resolver->srcsetForFormat($media, 'avif');
        $webpSrcset = $isOriginal ? null : $resolver->srcsetForFormat($media, 'webp');
        $width ??= $media->width;
        $height ??= $media->height;
        $alt ??= $media->displayAlt();
        $placeholderUrl = $placeholder && ! $isOriginal && ! $isContain && ! $media->has_alpha
            ? $resolver->placeholderUrl($media)
            : null;
    }

    // Honest alt: the media fallback chain, or an explicit alt the caller
    // already has (e.g. the project name). Never an invented description.
    // An empty alt is deliberate for decorative images.
    $alt ??= '';
@endphp

@if ($avifSrcset || $webpSrcset)
    <picture class="contents">
        @if ($avifSrcset)
            <source type="image/avif" srcset="{{ $avifSrcset }}" @if (filled($sizes)) sizes="{{ $sizes }}" @endif>
        @endif
        @if ($webpSrcset)
            <source type="image/webp" srcset="{{ $webpSrcset }}" @if (filled($sizes)) sizes="{{ $sizes }}" @endif>
        @endif
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="{{ $loading }}"
            decoding="async"
            @if (filled($srcset)) srcset="{{ $srcset }}" @endif
            @if (filled($sizes)) sizes="{{ $sizes }}" @endif
            @if ($width) width="{{ $width }}" @endif
            @if ($height) height="{{ $height }}" @endif
            @if (filled($fetchpriority)) fetchpriority="{{ $fetchpriority }}" @endif
            @if (filled($placeholderUrl)) style="background-image: url('{{ $placeholderUrl }}'); background-size: cover;" @endif
            {{ $attributes->class([$fitClass, $aspectClass]) }}
        >
    </picture>
@else
    <img
        src="{{ $src }}"
        alt="{{ $alt }}"
        loading="{{ $loading }}"
        decoding="async"
        @if (filled($srcset)) srcset="{{ $srcset }}" @endif
        @if (filled($sizes)) sizes="{{ $sizes }}" @endif
        @if ($width) width="{{ $width }}" @endif
        @if ($height) height="{{ $height }}" @endif
        @if (filled($fetchpriority)) fetchpriority="{{ $fetchpriority }}" @endif
        @if (filled($placeholderUrl)) style="background-image: url('{{ $placeholderUrl }}'); background-size: cover;" @endif
        {{ $attributes->class([$fitClass, $aspectClass]) }}
    >
@endif
