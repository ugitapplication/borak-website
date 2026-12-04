{{--
    Three doors — the homepage's three-way routing section.

    Three full-bleed photographic panels (Landowners, Buyers, Careers),
    each one link. Clean by design: no intro paragraph, no per-panel
    descriptions — each panel shows only its label, its serif headline
    and its underlined call to action. No Bangla text anywhere.

    Photographs are the Media Library record titled "Doors — Landowners"
    / "Doors — Buyers" / "Doors — Careers" when one exists, otherwise
    the bundled fallback — so the admin can swap any panel's photograph
    by uploading a new image under that title, no code change. The
    Buyers panel falls back to the first published project's cover;
    with no published project it renders as a dark panel with no photo.

    Links: all three doors are TEMPORARY until their pages land —
    Landowners goes to the contact form (purpose=landowner), Buyers to
    the projects listing, Careers to the contact page; each becomes a
    one-line swap when its page lands.
--}}
@php
    use App\Enums\PublicationStatus;
    use App\Models\Media;
    use App\Models\Project;

    $doorMedia = static function (string $title): ?Media {
        return Media::query()
            ->where('title', $title)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    };

    $buyerCover = Project::query()
        ->where('publication_status', PublicationStatus::Published)
        ->ordered()
        ->with('coverReference.media')
        ->first()?->coverReference?->media;

    $doors = [
        [
            'number' => '01',
            'label' => 'Landowners',
            'headline' => 'I own land.',
            'cta' => 'Partner with us',
            // Temporary: the Landowners page does not exist yet — the
            // door goes to the contact form with the landowner purpose
            // preselected. Swap to the Landowners page route when it lands.
            'url' => route('contact', ['purpose' => 'landowner']),
            'media' => $doorMedia('Doors — Landowners'),
            'fallback' => ['src' => asset('images/landowners-hero.jpg'), 'width' => 2400, 'height' => 1350],
        ],
        [
            'number' => '02',
            'label' => 'Buyers',
            'headline' => 'I need an address.',
            'cta' => 'Find your address',
            // Temporary: the Buyers page does not exist yet.
            'url' => route('projects.index'),
            'media' => $doorMedia('Doors — Buyers') ?? $buyerCover,
            'fallback' => null,
        ],
        [
            'number' => '03',
            'label' => 'Careers',
            'headline' => 'I want to build.',
            'cta' => 'See open roles',
            // Temporary: the Careers page does not exist yet.
            'url' => route('contact'),
            'media' => $doorMedia('Doors — Careers'),
            'fallback' => ['src' => asset('images/doors-careers.jpg'), 'width' => 2400, 'height' => 1600],
        ],
    ];
@endphp

<section class="doors border-y border-line bg-surface text-ink" id="doors" data-block-uuid="{{ $block->uuid }}">
    <div class="site-container py-16 md:py-24">
        <h2 class="kicker" data-reveal>Three doors</h2>

        <div class="doors__row mt-10 flex flex-col gap-3 lg:h-[68vh] lg:min-h-[520px] lg:flex-row" data-doors>
            @foreach ($doors as $index => $door)
                <article
                    class="doors__panel relative h-[50vh] min-h-[360px] overflow-hidden bg-surface-dark lg:h-auto lg:min-h-0"
                    style="--reveal-delay: {{ $index * 120 }}ms"
                    data-reveal
                >
                    <a
                        href="{{ $door['url'] }}"
                        class="doors__link absolute inset-0 block text-on-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        @if ($door['media'] !== null)
                            <x-ui.image
                                :media="$door['media']"
                                :alt="''"
                                sizes="(min-width: 1024px) 55vw, 100vw"
                                :loading="$index === 0 ? 'eager' : 'lazy'"
                                :fetchpriority="$index === 0 ? 'high' : null"
                                class="doors__img absolute inset-0"
                            />
                        @elseif ($door['fallback'] !== null)
                            <img
                                src="{{ $door['fallback']['src'] }}"
                                alt=""
                                width="{{ $door['fallback']['width'] }}"
                                height="{{ $door['fallback']['height'] }}"
                                loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                @if ($index === 0) fetchpriority="high" @endif
                                decoding="async"
                                class="doors__img absolute inset-0 h-full w-full object-cover"
                            >
                        @endif
                        <span aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-surface-dark via-surface-dark/45 to-surface-dark/5"></span>
                        {{-- Top scrim for the eyebrow: the bottom-up gradient
                            leaves the top of the photo bright, and white
                            mono text over a bright sky washes out (the
                            Buyers cover proved it). This fades out well
                            above the headline, so the photo stays bright. --}}
                        <span aria-hidden="true" class="absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-surface-dark/70 via-surface-dark/30 to-transparent"></span>

                        <span class="doors__eyebrow absolute left-5 top-5 md:left-7 md:top-7">{{ $door['number'] }} — {{ $door['label'] }}</span>

                        <span class="absolute inset-x-5 bottom-6 block md:inset-x-7 md:bottom-8">
                            <span class="doors__title block font-serif">{{ $door['headline'] }}</span>
                            <span class="doors__cta mt-6 inline-flex items-center gap-3 border-b border-on-dark/60 pb-1 text-[15px]">
                                {{ $door['cta'] }}
                                <svg class="doors__arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12h15m0 0-6-6m6 6-6 6"/></svg>
                            </span>
                        </span>
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>
