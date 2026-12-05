{{--
    Company intro — ERA (clean homepage rebuild, 2026-12-05).

    The same company introduction as the legacy `company_intro` block —
    same admin fields, same verified copy — rendered in the ERA design
    language: a sky band that rises with the arch dome straight after
    the search strip, the tall main image with an optional smaller
    overlapping second image beside an eyebrow, a serif word-masked
    headline and two link calls to action.

    The legacy `company-intro.blade.php` is NOT touched: it stays as the
    old design until HASAN deletes it. This blade is the only rendering
    of the `intro-era` block type, wired as the homepage's intro section
    (HomepageSections, after Search).

    Motion: the section carries data-arch, so the dome flattens as it
    arrives (entry-driven, like the other plain ERA sections). The top
    padding is pt-36 (144px) so the image's top-left corner clears the
    200px desktop dome at the container edge — the same clearance the
    Doors section uses. The image entrance is the Borak rule (main image
    rises, secondary starts right and below, 200ms later, decode-gated);
    the headline rises word by word; the copy reveals with staggered
    delays. On mobile the columns stack: image first, copy below.

    Photographs: the block's Media Library images, else text only —
    never a broken image or an admin hint.
--}}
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

<section id="intro-era-{{ $block->uuid }}" class="intro-era bg-era-sky text-ink" data-arch data-pinned-progress data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="intro-era__sticky">
    @if (filled($config['eyebrow'] ?? null))
        {{--
            Dome title (ERA, 2026-12-05): the CMS eyebrow, curved along
            the dome's top edge — the live ERA site's "THREE REASONS TO
            CHOOSE ERA" on its Benefits dome. The arc is drawn by JS
            (app.js arch updater) from the same --arch that flattens the
            dome, so the title rides the dome while it arrives. It never
            flattens: as --arch → 0 it fades out (motion.css) and the
            plain eyebrow in the copy below takes over. aria-hidden —
            the plain eyebrow is the accessible text. Without JS the path
            stays empty and nothing renders.
        --}}
        <svg class="intro-dome-title" data-dome-title aria-hidden="true" focusable="false">
            <defs>
                <path id="intro-dome-title-path-{{ $block->uuid }}" d="" />
            </defs>
            <text><textPath href="#intro-dome-title-path-{{ $block->uuid }}" startOffset="50%" text-anchor="middle">{{ $config['eyebrow'] }}</textPath></text>
        </svg>
    @endif
    <div class="site-container pt-36 pb-40 md:pb-48">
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
                                class="intro-media__overlap absolute -bottom-0 right-3 w-[40%] max-w-44 border-4 border-era-sky shadow-xl lg:-right-4 lg:w-[180px] lg:max-w-none"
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
                        <div class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-4 md:gap-x-8" data-reveal style="--reveal-delay: 240ms">
                            @if ($hasPrimaryCta)
                                <a href="{{ $config['primary_cta_url'] }}" class="link-line cta-arrow text-sm md:text-[15px] font-medium text-ink">
                                    {{ $config['primary_cta_label'] }}
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                                </a>
                            @endif

                            @if ($hasSecondaryCta)
                                <a href="{{ $config['secondary_cta_url'] }}" class="link-line cta-arrow text-sm md:text-[15px] font-medium text-ink">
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
                    <div class="mt-8 flex flex-wrap items-center gap-x-4 gap-y-4 md:gap-x-8" data-reveal style="--reveal-delay: 240ms">
                        @if ($hasPrimaryCta)
                            <a href="{{ $config['primary_cta_url'] }}" class="link-line cta-arrow text-sm md:text-[15px] font-medium text-ink">
                                {{ $config['primary_cta_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif

                        @if ($hasSecondaryCta)
                            <a href="{{ $config['secondary_cta_url'] }}" class="link-line cta-arrow text-sm md:text-[15px] font-medium text-ink">
                                {{ $config['secondary_cta_label'] }}
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
    </div>

    {{--
        Pin spacer (ERA, 2026-12-05): the pin length. The section's
        height is the sticky stage (the content) + this spacer, so the
        pin driver in app.js travels 80vh while the stage is stuck.
        Height 0 unless .intro-era--js engages (desktop, JS, motion
        allowed) — without it there is no extra space at all.
    --}}
    <div class="intro-era__spacer" aria-hidden="true"></div>

    <script>
        (function () {
            var section = document.getElementById('intro-era-{{ $block->uuid }}');
            if (!section) { return; }

            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var desktop = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile and reduced motion: the intro stays a plain
            // entry-driven section — the dome flattens as it arrives,
            // the title fades, everything readable.
            if (reducedMotion || !desktop) { return; }

            // The pinned layout only applies with JS running: without
            // it the intro stays stacked and readable.
            section.classList.add('intro-era--js');
        })();
    </script>
</section>
