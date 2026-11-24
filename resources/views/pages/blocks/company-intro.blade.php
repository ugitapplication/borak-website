@php
    use App\Models\Media;
    use App\Support\Pages\PageContentRenderer;

    $heading = trim((string) ($config['heading'] ?? ''));
    $headingWords = preg_split('/\s+/', $heading, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $body = PageContentRenderer::sanitizer()->sanitize((string) ($config['body'] ?? ''));

    $mainImage = null;
    $secondaryImage = null;

    foreach (['media_id' => 'mainImage', 'secondary_media_id' => 'secondaryImage'] as $key => $variable) {
        if (! filled($config[$key] ?? null)) {
            continue;
        }

        $media = Media::query()
            ->whereKey((int) $config[$key])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();

        if ($media !== null) {
            $$variable = $media;
        }
    }

    /*
     * The second image only ever overlaps the main image: with no main
     * image it is ignored, and with no image at all the section renders
     * text only — never a broken image or an admin hint.
     */
    $hasSecondary = $mainImage !== null && $secondaryImage !== null;
    $hasPrimaryCta = filled($config['primary_cta_label'] ?? null) && filled($config['primary_cta_url'] ?? null);
    $hasSecondaryCta = filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_url'] ?? null);
    $truncateBody = (bool) ($config['truncate_body'] ?? false);
@endphp

<section class="intro-section bg-surface" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-16 md:py-24">
        @if ($mainImage !== null)
            <div class="grid items-center gap-10 lg:grid-cols-[44%_48%] lg:justify-between">
                <div>
                    <div class="relative {{ $hasSecondary ? 'pb-8' : '' }}">
                        <span class="intro-media__rule" aria-hidden="true"></span>

                        <figure class="intro-media lg:max-w-[480px]" data-clip-reveal>
                            <x-ui.image
                                :media="$mainImage"
                                :alt="$mainImage->displayAlt() ?? ''"
                                aspect="auto"
                                loading="eager"
                                fetchpriority="high"
                                sizes="(max-width: 1024px) 100vw, 480px"
                                class="aspect-[4/5]"
                            />

                            @if (filled($config['image_caption'] ?? null))
                                <figcaption class="intro-media__caption">{{ $config['image_caption'] }}</figcaption>
                            @endif
                        </figure>

                        @if (filled($config['image_label'] ?? null))
                            <span class="intro-media__label u-eyebrow">{{ $config['image_label'] }}</span>
                        @endif

                        @if ($hasSecondary)
                            <figure
                                class="intro-media__overlap absolute -bottom-0 right-3 w-[40%] max-w-44 border-4 border-surface shadow-xl lg:-right-4 lg:w-[180px] lg:max-w-none"
                                data-clip-reveal
                                style="--clip-delay: 200ms; --enter-x: 32px; --enter-y: 18px"
                            >
                                <x-ui.image
                                    :media="$secondaryImage"
                                    :alt="$secondaryImage->displayAlt() ?? ''"
                                    aspect="portrait"
                                    sizes="180px"
                                    class="lg:aspect-[4/5]"
                                />
                            </figure>
                        @endif
                    </div>

                    @if (filled($config['image_note'] ?? null))
                        <p class="intro-media__note" data-reveal>
                            <span class="intro-media__note-rule" aria-hidden="true"></span>
                            <span>{{ $config['image_note'] }}</span>
                        </p>
                    @endif
                </div>

                <div class="intro-copy">
                    @if (filled($config['eyebrow'] ?? null))
                        <p class="u-eyebrow intro-eyebrow" data-reveal style="--reveal-delay: 350ms"><span class="intro-eyebrow__rule" aria-hidden="true"></span>{{ $config['eyebrow'] }}</p>
                    @endif

                    @if ($headingWords !== [])
                        <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink" data-word-reveal>@foreach ($headingWords as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ $loop->index * 70 }}ms">{{ $word }}</span></span>@if (! $loop->last) @endif @endforeach</h2>
                    @endif

                    <div class="prose mt-6{{ $truncateBody ? ' intro-body--truncated' : '' }}" data-reveal style="--reveal-delay: 120ms"@if ($truncateBody) data-truncate id="intro-body-{{ $block->uuid }}" @endif>
                        {!! $body !!}
                    </div>

                    @if ($truncateBody)
                        <button type="button" class="intro-read-more" data-read-more aria-expanded="false" aria-controls="intro-body-{{ $block->uuid }}" data-label-more="Read more" data-label-less="Read less">
                            <span data-read-more-label>Read more</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg>
                        </button>
                    @endif

                    @if (filled($config['statement'] ?? null))
                        <p class="intro-statement" data-reveal style="--reveal-delay: 180ms">{{ $config['statement'] }}</p>
                    @endif

                    @if ($hasPrimaryCta || $hasSecondaryCta)
                        <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4" data-reveal style="--reveal-delay: 240ms">
                            @if ($hasPrimaryCta)
                                <a href="{{ $config['primary_cta_url'] }}" class="link-line cta-arrow text-[15px] font-medium text-ink">
                                    {{ $config['primary_cta_label'] }}
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                </a>
                            @endif

                            @if ($hasSecondaryCta)
                                <a href="{{ $config['secondary_cta_url'] }}" class="link-line cta-arrow text-[15px] font-medium text-ink">
                                    {{ $config['secondary_cta_label'] }}
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="intro-copy max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow intro-eyebrow" data-reveal style="--reveal-delay: 350ms"><span class="intro-eyebrow__rule" aria-hidden="true"></span>{{ $config['eyebrow'] }}</p>
                @endif

                @if ($headingWords !== [])
                    <h2 class="mt-4 font-serif text-display font-normal text-balance text-ink" data-word-reveal>@foreach ($headingWords as $word)<span class="word-mask"><span class="word-mask__inner" style="--word-delay: {{ $loop->index * 70 }}ms">{{ $word }}</span></span>@if (! $loop->last) @endif @endforeach</h2>
                @endif

                <div class="prose mt-6{{ $truncateBody ? ' intro-body--truncated' : '' }}" data-reveal style="--reveal-delay: 120ms"@if ($truncateBody) data-truncate id="intro-body-{{ $block->uuid }}" @endif>
                    {!! $body !!}
                </div>

                @if ($truncateBody)
                    <button type="button" class="intro-read-more" data-read-more aria-expanded="false" aria-controls="intro-body-{{ $block->uuid }}" data-label-more="Read more" data-label-less="Read less">
                        <span data-read-more-label>Read more</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg>
                    </button>
                @endif

                @if (filled($config['statement'] ?? null))
                    <p class="intro-statement" data-reveal style="--reveal-delay: 180ms">{{ $config['statement'] }}</p>
                @endif

                @if ($hasPrimaryCta || $hasSecondaryCta)
                    <div class="mt-8 flex flex-wrap items-center gap-x-8 gap-y-4" data-reveal style="--reveal-delay: 240ms">
                        @if ($hasPrimaryCta)
                            <a href="{{ $config['primary_cta_url'] }}" class="link-line cta-arrow text-[15px] font-medium text-ink">
                                {{ $config['primary_cta_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif

                        @if ($hasSecondaryCta)
                            <a href="{{ $config['secondary_cta_url'] }}" class="link-line cta-arrow text-[15px] font-medium text-ink">
                                {{ $config['secondary_cta_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
