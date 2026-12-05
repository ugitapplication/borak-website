{{--
    About — ERA editorial. The About page's statement sections (Who We
    Are, We Belong, Foundation of Passion, Our Logo and Statement,
    Company Profile, Company Charter) in the calm ERA treatment.

    Same config shape as the generic Editorial block; only the
    presentation differs: blur-settling serif headings (the site-wide
    section-heading entrance — headings stay one contiguous run of
    text for find-in-page and extraction), images that enter
    slowly from their own side (decode-gated, 1s on the
    cubic-bezier(0.22, 1, 0.36, 1) curve), portraits that drift on
    desktop parallax, logos rendered whole and never cropped. The
    body copy rises as one column — except the Logo statement, whose
    four paragraphs reveal one by one (the fixed-design section is
    matched by label, as the seeder's sync does).

    On mobile the order is heading, then image, then copy — the visitor
    learns what the section is before meeting its picture.
--}}
@php
    use App\Models\Media;
    use App\Support\Pages\PageContentRenderer;

    $tone = $config['tone'] ?? 'default';
    $onDark = $tone === 'dark';
    $sectionClass = match ($tone) {
        'subtle' => 'bg-surface-subtle border-y border-line',
        'dark' => 'bg-surface-dark text-on-dark',
        default => 'bg-surface',
    };

    $resolveImage = static fn (mixed $id): ?Media => filled($id)
        ? Media::query()
            ->whereKey((int) $id)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first()
        : null;

    $image = $resolveImage($config['media_id'] ?? null);
    $secondaryImage = $resolveImage($config['secondary_media_id'] ?? null);

    $portraitFrame = static fn (?Media $media): bool => $media !== null
        && (int) ($media->height ?? 0) > (int) ($media->width ?? 0);

    $containFit = ($config['media_fit'] ?? 'cover') === 'contain';

    $imageFirst = ($config['media_position'] ?? 'right') === 'left';
    $body = PageContentRenderer::sanitizer()->sanitize((string) $config['body']);
    $highlights = array_values(array_filter(
        (array) ($config['highlights'] ?? []),
        static fn (mixed $item): bool => is_array($item) && filled($item['title'] ?? null),
    ));

    /*
     * The image column glides in from its own side (--enter-x) while
     * the copy rises from below, so the two halves meet in the middle.
     * Portraits drift gently on desktop parallax — the attribute sits
     * on the image itself (the Interior/Architecture pattern), inside
     * the overflow-hidden frame, so the 1.12 scale never exposes an
     * edge and never fights the figure's decode-gated entrance.
     */
    $enterX = $imageFirst ? '-32px' : '32px';
    $mediaColumn = $imageFirst ? 'lg:col-start-1' : 'lg:col-start-2';
    $copyColumn = $imageFirst ? 'lg:col-start-2' : 'lg:col-start-1';
    $imageIsPortrait = $portraitFrame($image);
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
    $headerTheme = $onDark ? 'dark' : 'light';

    /*
     * The Logo statement is the one section whose copy reveals
     * paragraph by paragraph. Its body is four plain paragraphs, so
     * the split is safe; every other section rises as one column
     * (and keeps its drop cap, which needs the prose div intact).
     */
    $isLogoStatement = ($block->label ?? null) === 'Our Logo and Statement';
    $logoParagraphs = [];

    if ($isLogoStatement) {
        $logoParagraphs = array_values(array_filter(
            preg_split('/(?<=<\/p>)\s*/', $body) ?: [],
            static fn (string $chunk): bool => trim(strip_tags($chunk)) !== '',
        ));
    }
@endphp

<section @if ($anchor !== null) id="{{ $anchor }}" @endif class="{{ $sectionClass }}" data-header-theme="{{ $headerTheme }}" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-16 md:py-24">
        @if ($image !== null)
            <div class="flex flex-col gap-10 lg:grid lg:grid-cols-2 lg:grid-rows-[min-content_1fr] lg:gap-x-16 lg:gap-y-0">
                <div class="{{ $copyColumn }} lg:row-start-1">
                    @if (filled($config['eyebrow'] ?? null))
                        <p class="u-eyebrow{{ $onDark ? ' u-eyebrow--on-dark' : '' }}" data-reveal>{{ $config['eyebrow'] }}</p>
                    @endif

                    <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance {{ $onDark ? 'text-on-dark' : 'text-ink' }}">{{ $config['heading'] }}</h2>
                </div>

                <div class="{{ $mediaColumn }} lg:row-span-2 lg:row-start-1">
                    @php
                        $figureClass = $containFit
                            ? 'media-frame--bare mx-auto w-full max-w-[30rem] p-6 md:p-10'
                            : ($imageIsPortrait
                                ? 'aspect-[4/5] w-full lg:max-w-[34rem] ' . ($imageFirst ? '' : 'lg:ml-auto')
                                : 'max-lg:aspect-[4/3]');
                        $imgClass = $containFit
                            ? ''
                            : ($imageIsPortrait
                                ? 'h-full object-cover object-top'
                                : 'max-lg:h-full max-lg:object-cover');
                        $figureToneClass = $containFit ? '' : ($onDark ? 'border-white/15 bg-white/5' : '');
                    @endphp
                    <figure class="media-frame relative {{ $figureClass }} {{ $figureToneClass }}" data-clip-reveal style="--enter-x: {{ $enterX }}; --enter-y: 16px">
                        <x-ui.image
                            :media="$image"
                            :alt="$image->displayAlt() ?? ''"
                            :fit="$containFit ? 'contain' : 'cover'"
                            sizes="(max-width: 1024px) 100vw, 50vw"
                            class="{{ $imgClass }}"
                            @if ($imageIsPortrait) data-parallax="0.04" @endif
                        />
                        @if (filled($config['media_caption'] ?? null))
                            <figcaption class="media-caption">{{ $config['media_caption'] }}</figcaption>
                        @endif
                    </figure>

                    @if ($secondaryImage !== null)
                        @php
                            $secondaryIsPortrait = $portraitFrame($secondaryImage);
                            $secondaryFigureClass = $containFit
                                ? 'media-frame--bare mx-auto w-full max-w-[30rem] p-6 md:p-10'
                                : ($secondaryIsPortrait
                                    ? 'aspect-[4/5] w-full lg:max-w-[34rem] ' . ($imageFirst ? '' : 'lg:ml-auto')
                                    : 'max-lg:aspect-[4/3]');
                            $secondaryImgClass = $containFit
                                ? ''
                                : ($secondaryIsPortrait
                                    ? 'h-full object-cover object-top'
                                    : 'max-lg:h-full max-lg:object-cover');
                            $secondaryFigureToneClass = $containFit ? '' : ($onDark ? 'border-white/15 bg-white/5' : '');
                        @endphp
                        <figure class="media-frame relative mt-4 md:mt-6 {{ $secondaryFigureClass }} {{ $secondaryFigureToneClass }}" data-clip-reveal style="--enter-x: {{ $enterX }}; --enter-y: 16px; --clip-delay: 220ms">
                            <x-ui.image
                                :media="$secondaryImage"
                                :alt="$secondaryImage->displayAlt() ?? ''"
                                :fit="$containFit ? 'contain' : 'cover'"
                                sizes="(max-width: 1024px) 100vw, 50vw"
                                class="{{ $secondaryImgClass }}"
                            />
                            @if (filled($config['secondary_media_caption'] ?? null))
                                <figcaption class="media-caption">{{ $config['secondary_media_caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                </div>

                <div class="{{ $copyColumn }} lg:row-start-2">
                    @if ($isLogoStatement && $logoParagraphs !== [])
                        <div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}">
                            @foreach ($logoParagraphs as $paragraph)
                                <div data-reveal style="--reveal-delay: {{ $loop->index * 160 }}ms">{!! $paragraph !!}</div>
                            @endforeach
                        </div>
                    @else
                        <div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}{{ ! empty($config['drop_cap']) ? ' prose--dropcap' : '' }}" data-reveal style="--reveal-delay: 140ms">
                            {!! $body !!}
                        </div>
                    @endif

                    @if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
                        <div class="mt-8" data-reveal style="--reveal-delay: 220ms">
                            <x-ui.button
                                :href="$config['cta_url']"
                                variant="{{ $onDark ? 'primary' : 'outline' }}"
                                size="md"
                            >
                                {{ $config['cta_label'] }}
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="max-w-3xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow{{ $onDark ? ' u-eyebrow--on-dark' : '' }}" data-reveal>{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-4 font-serif text-display font-normal text-balance {{ $onDark ? 'text-on-dark' : 'text-ink' }}">{{ $config['heading'] }}</h2>

                @if ($isLogoStatement && $logoParagraphs !== [])
                    <div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}">
                        @foreach ($logoParagraphs as $paragraph)
                            <div data-reveal style="--reveal-delay: {{ $loop->index * 160 }}ms">{!! $paragraph !!}</div>
                        @endforeach
                    </div>
                @else
                    <div class="prose mt-6 {{ $onDark ? 'prose--on-dark' : '' }}{{ ! empty($config['drop_cap']) ? ' prose--dropcap' : '' }}" data-reveal style="--reveal-delay: 140ms">
                        {!! $body !!}
                    </div>
                @endif

                @if (filled($config['cta_label'] ?? null) && filled($config['cta_url'] ?? null))
                    <div class="mt-8" data-reveal style="--reveal-delay: 220ms">
                        <x-ui.button
                            :href="$config['cta_url']"
                            variant="{{ $onDark ? 'primary' : 'outline' }}"
                            size="md"
                        >
                            {{ $config['cta_label'] }}
                        </x-ui.button>
                    </div>
                @endif
            </div>
        @endif

        @if ($highlights !== [])
            @php
                $highlightCellClass = $onDark
                    ? 'bg-white/5'
                    : ($tone === 'subtle' ? 'bg-surface' : 'bg-surface-subtle');
                $highlightGridClass = match (count($highlights)) {
                    2 => 'sm:grid-cols-2',
                    3 => 'sm:grid-cols-3',
                    4 => 'sm:grid-cols-2 lg:grid-cols-4',
                    default => '',
                };
            @endphp

            <div class="mt-14 grid gap-px border {{ $onDark ? 'border-white/15 bg-white/15' : 'border-line bg-line' }} {{ $highlightGridClass }}">
                @foreach ($highlights as $highlight)
                    <div class="{{ $highlightCellClass }} p-6 md:p-7" data-reveal style="--reveal-delay: {{ $loop->index * 110 }}ms">
                        <h3 class="font-serif text-xl {{ $onDark ? 'text-on-dark' : 'text-ink' }}">{{ $highlight['title'] }}</h3>
                        @if (filled($highlight['description'] ?? null))
                            <p class="mt-2 text-sm leading-relaxed {{ $onDark ? 'text-on-dark-muted' : 'text-muted' }}">{{ $highlight['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
