@php
    use App\Models\Media;

    $align = ($config['align'] ?? 'left') === 'center' ? 'center' : 'left';
    $hasBackground = filled($config['background_media_id'] ?? null);
    $background = null;

    if ($hasBackground) {
        $background = Media::query()
            ->whereKey((int) $config['background_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $backgroundUrl = $background ? app(\App\Support\Media\MediaUrlResolver::class)->url($background, 'original') : null;
    $onImage = $backgroundUrl !== null;
@endphp

<section class="relative {{ $onImage ? 'overflow-hidden' : 'border-b border-line bg-surface-subtle' }}" data-block-uuid="{{ $block->uuid }}">
    @if ($onImage)
        <img
            src="{{ $backgroundUrl }}"
            alt="{{ $background->alt_text ?? '' }}"
            width="{{ $background->width }}"
            height="{{ $background->height }}"
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 h-full w-full object-cover"
        >
        <div aria-hidden="true" class="absolute inset-0 bg-ink/65"></div>
    @endif

    <div class="site-container relative flex flex-col gap-6 py-20 md:py-28 {{ $align === 'center' ? 'items-center text-center' : 'items-start text-left' }}">
        @if (filled($config['eyebrow'] ?? null))
            <p class="u-eyebrow{{ $onImage ? ' u-eyebrow--on-dark' : '' }}">{{ $config['eyebrow'] }}</p>
        @endif

        <h1 class="max-w-4xl font-serif text-hero font-normal text-balance {{ $onImage ? 'text-surface' : 'text-ink' }}">
            {{ $config['heading'] }}
        </h1>

        @if (filled($config['description'] ?? null))
            <p class="max-w-2xl text-lg leading-7 {{ $onImage ? 'text-surface/90' : 'text-muted' }}">
                {{ $config['description'] }}
            </p>
        @endif

        @if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
            <div class="mt-2">
                <x-ui.button :href="$config['cta_url']" variant="primary" size="lg">
                    {{ $config['cta_label'] }}
                </x-ui.button>
            </div>
        @endif
    </div>
</section>
