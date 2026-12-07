{{--
    Partners & Buyers — the homepage's two-way routing section (ERA Connect).

    Two photographic panels — Buyers first, Landowners second — each
    the whole card a link, on a cream section under a centred serif
    headline. Each panel shows its kicker, its serif headline, a short
    description and a pill button. There is no Careers panel.

    Everything is CMS-driven (DoorsBlock): the section eyebrow and
    headline, and each panel's kicker, headline, description, button
    label, link and photograph. Photographs resolve in this order: the
    photo picked in the editor, the Media Library record titled
    "Doors — Buyers" / "Doors — Landowners", then the bundled fallback
    (Buyers: a stock interior; Landowners: the landowners hero). The
    Buyers panel also falls back to the first published project's cover
    before the bundled photograph, so the admin can swap any panel's
    photograph by picking one in the editor or uploading an image under
    the matching title, no code change.

    The section keeps its arch dome (data-arch) and the eyebrow +
    headline carry the shared reveal. The cards have no reveal, no
    stagger and no accordion — the reference is a plain two-column
    grid. The button is a span (the whole card is already the link)
    with the site's fill-rise hover: brand-blue fill, cream label.
--}}
@php
    use App\Enums\PublicationStatus;
    use App\Models\Media;
    use App\Models\Project;
    use App\Support\Blocks\Types\DoorsBlock;

    $doorMedia = static function (string $title): ?Media {
        return Media::query()
            ->where('title', $title)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    };

    $pickedMedia = static function (mixed $photoId): ?Media {
        if ($photoId === null) {
            return null;
        }

        $picked = Media::query()->whereKey((int) $photoId)->first();

        return $picked instanceof Media && $picked->isImage() ? $picked : null;
    };

    $buyerCover = Project::query()
        ->where('publication_status', PublicationStatus::Published)
        ->ordered()
        ->with('coverReference.media')
        ->first()?->coverReference?->media;

    $eyebrow = trim((string) ($config['eyebrow'] ?? DoorsBlock::defaultEyebrow()));
    $headline = trim((string) ($config['headline'] ?? DoorsBlock::defaultHeadline()));

    $defaults = DoorsBlock::defaultPanels();
    $buyers = array_merge($defaults['buyers'], (array) ($config['buyers'] ?? []));
    $landowners = array_merge($defaults['landowners'], (array) ($config['landowners'] ?? []));

    $panels = [
        [
            'kicker' => trim((string) $buyers['kicker']),
            'headline' => trim((string) $buyers['headline']),
            'description' => trim((string) $buyers['description']),
            'button_label' => trim((string) $buyers['button_label']),
            'url' => filled($buyers['link'] ?? null) ? (string) $buyers['link'] : route('buyers.index'),
            'media' => $pickedMedia($buyers['photo_media_id'] ?? null)
                ?? $doorMedia('Doors — Buyers')
                ?? $buyerCover,
            'fallback' => ['src' => asset('images/interior-living-1.jpg'), 'width' => 1920, 'height' => 1281],
        ],
        [
            'kicker' => trim((string) $landowners['kicker']),
            'headline' => trim((string) $landowners['headline']),
            'description' => trim((string) $landowners['description']),
            'button_label' => trim((string) $landowners['button_label']),
            'url' => filled($landowners['link'] ?? null) ? (string) $landowners['link'] : route('landowners.index'),
            'media' => $pickedMedia($landowners['photo_media_id'] ?? null)
                ?? $doorMedia('Doors — Landowners'),
            'fallback' => ['src' => asset('images/landowners-hero.jpg'), 'width' => 2400, 'height' => 1350],
        ],
    ];
@endphp

<section class="bg-era-cream py-24 text-era-navy md:py-40" id="doors" data-arch data-block-uuid="{{ $block->uuid }}">
    <div class="site-container">
        @if ($eyebrow !== '')
            <p class="text-center text-[11px] font-bold uppercase tracking-[0.048em]" data-reveal>{{ $eyebrow }}</p>
        @endif

        @if ($headline !== '')
            <h2 class="mt-8 text-center font-display text-[clamp(2.5rem,7.08vw,8.5rem)] uppercase leading-[0.877] tracking-[-0.024em]" data-reveal>{!! strip_tags($headline, '<br>') !!}</h2>
        @endif

        <div class="mt-16 grid gap-6 md:grid-cols-2">
            @foreach ($panels as $index => $panel)
                <a
                    href="{{ $panel['url'] }}"
                    class="doors-card relative flex min-h-[60vh] flex-col justify-end overflow-hidden rounded-[2px] p-8 text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:min-h-[72vh] md:p-12"
                >
                    @if ($panel['media'] !== null)
                        <x-ui.image
                            :media="$panel['media']"
                            :alt="''"
                            sizes="(min-width: 1024px) 50vw, 100vw"
                            :loading="$index === 0 ? 'eager' : 'lazy'"
                            :fetchpriority="$index === 0 ? 'high' : null"
                            class="doors-card__img absolute inset-0"
                        />
                    @else
                        <img
                            src="{{ $panel['fallback']['src'] }}"
                            alt=""
                            width="{{ $panel['fallback']['width'] }}"
                            height="{{ $panel['fallback']['height'] }}"
                            loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                            @if ($index === 0) fetchpriority="high" @endif
                            decoding="async"
                            class="doors-card__img absolute inset-0 h-full w-full object-cover"
                        >
                    @endif
                    <span aria-hidden="true" class="doors-card__overlay absolute inset-0"></span>

                    <span class="relative z-[2]">
                        <span class="mb-4 block text-[11px] font-bold uppercase tracking-[0.048em] text-brand-300">{{ $panel['kicker'] }}</span>
                        <span class="block font-display text-[clamp(2.25rem,4.5vw,4.5rem)] uppercase leading-[0.877] tracking-[-0.024em]">{{ $panel['headline'] }}</span>
                        <span class="mb-8 mt-5 block max-w-[420px] text-[15px] leading-[1.6] text-white/85">{{ $panel['description'] }}</span>
                        <span class="doors-card__btn">
                            <span class="doors-card__btn-fill" aria-hidden="true"></span>
                            <span class="doors-card__btn-label">
                                <span>{{ $panel['button_label'] }}</span>
                                <span aria-hidden="true">{{ $panel['button_label'] }}</span>
                            </span>
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
