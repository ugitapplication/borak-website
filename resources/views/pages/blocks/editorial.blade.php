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

    /*
     * A portrait photograph (a founder's or leader's headshot) must not
     * be stretched down the whole column at its natural aspect, and a
     * landscape crop would cut the face in half. Portraits get a
     * deliberate 4:5 frame at a capped width, anchored to the top of
     * the photograph so the face always survives the crop; landscape
     * photographs keep their natural desktop shape.
     */
    $portraitFrame = static fn (?Media $media): bool => $media !== null
        && (int) ($media->height ?? 0) > (int) ($media->width ?? 0);

    /*
     * A logo or graphic is never cropped, stretched or boxed into a
     * photograph's frame: it sits whole, at its natural shape, centred
     * in the column with air around it, and its transparency (if any)
     * shows the section colour straight through.
     */
    $containFit = ($config['media_fit'] ?? 'cover') === 'contain';

    $imageFirst = ($config['media_position'] ?? 'right') === 'left';
    $body = PageContentRenderer::sanitizer()->sanitize((string) $config['body']);
    $highlights = array_values(array_filter(
        (array) ($config['highlights'] ?? []),
        static fn (mixed $item): bool => is_array($item) && filled($item['title'] ?? null),
    ));

    /*
     * Entrance choreography: the image column glides in from its own
     * side while the copy enters from the opposite side, so the two
     * halves meet in the middle. On mobile the order is heading, then
     * image, then copy — the visitor learns what the section is before
     * meeting its picture.
     */
    $mediaRevealClass = $imageFirst ? 'reveal-from-left' : 'reveal-from-right';
    $copyReveal = $imageFirst ? 'right' : 'left';
    $mediaColumn = $imageFirst ? 'lg:col-start-1' : 'lg:col-start-2';
    $copyColumn = $imageFirst ? 'lg:col-start-2' : 'lg:col-start-1';
    $anchor = filled($config['anchor_id'] ?? null) ? (string) $config['anchor_id'] : null;
@endphp

<section @if ($anchor !== null) id="{{ $anchor }}" @endif class="{{ $sectionClass }}" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-16 md:py-24">
        @if ($image !== null)
            {{-- Rows are sized min-content + 1fr so the row-spanning
                 image column's extra height is absorbed below the body
                 copy instead of stretching the heading's row and opening
                 a dead gap between heading and text. --}}
            <div class="flex flex-col gap-10 lg:grid lg:grid-cols-2 lg:grid-rows-[min-content_1fr] lg:gap-x-16 lg:gap-y-0">
                <div class="{{ $copyColumn }} lg:row-start-1" data-reveal="{{ $copyReveal }}">
                    @include('pages.blocks.partials.editorial-heading', [
                        'config' => $config,
                        'onDark' => $onDark,
                    ])
                </div>

                <div class="{{ $mediaColumn }} {{ $mediaRevealClass }} lg:row-span-2 lg:row-start-1" data-clip-reveal>
                    @php
                        $imageIsPortrait = $portraitFrame($image);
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
                    <figure class="media-frame relative {{ $figureClass }} {{ $figureToneClass }}">
                        <x-ui.image
                            :media="$image"
                            :alt="$image->displayAlt() ?? ''"
                            :fit="$containFit ? 'contain' : 'cover'"
                            sizes="(max-width: 1024px) 100vw, 50vw"
                            class="{{ $imgClass }}"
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
                        <figure class="media-frame relative mt-4 md:mt-6 {{ $secondaryFigureClass }} {{ $secondaryFigureToneClass }}">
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

                <div class="{{ $copyColumn }} lg:row-start-2" data-reveal="{{ $copyReveal }}" style="--reveal-delay: 140ms">
                    @include('pages.blocks.partials.editorial-body', [
                        'config' => $config,
                        'body' => $body,
                        'onDark' => $onDark,
                    ])
                </div>
            </div>
        @else
            <div class="max-w-3xl">
                @include('pages.blocks.partials.editorial-heading', [
                    'config' => $config,
                    'onDark' => $onDark,
                ])
                @include('pages.blocks.partials.editorial-body', [
                    'config' => $config,
                    'body' => $body,
                    'onDark' => $onDark,
                ])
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
