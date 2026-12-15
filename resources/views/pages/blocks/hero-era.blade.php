@php
    use App\Models\Media;

    /*
     * ERA pinned hero (Phase 2).
     *
     * Day photograph resolution: this block's background image → the
     * Media Library image titled "Homepage — Hero Day" → the bundled
     * Park Valley photograph (2400px). Night photograph resolution:
     * this block's night image → the Media Library image titled
     * "Homepage — Hero Night" → no image, in which case a dusk filter
     * + tint + glow over the day photograph stands in and the two
     * photographs crossfade only when a night photograph exists. The
     * .refs day/night pair from the Arena template is NOT used — it
     * shows the ERA Residence renders in Spain, not Park Valley.
     *
     * Hotspot pins: the block's `tips` repeater (title, text, x/y in %),
     * falling back to the template trio below when the block was saved
     * before the repeater existed. Pins with no title or text are
     * dropped, and positions are clamped to 0-100 defensively.
     * No .decor element anywhere — the template's opaque ::after
     * painted over the card text (template bug #2).
     *
     * The H1 uses the proven Direction B word-mask system
     * (data-word-reveal + .word-mask__inner) so it actually reveals
     * (template bug #1). "Since 1991" is text only: the header already
     * carries the logo, and a second logo mark in the hero is banned.
     */
    $dayMedia = null;

    if (filled($config['background_media_id'] ?? null)) {
        $dayMedia = Media::query()
            ->whereKey((int) $config['background_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $dayMedia ??= Media::query()
        ->where('title', 'Homepage — Hero Day')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();

    $nightMedia = null;

    if (filled($config['night_media_id'] ?? null)) {
        $nightMedia = Media::query()
            ->whereKey((int) $config['night_media_id'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }

    $nightMedia ??= Media::query()
        ->where('title', 'Homepage — Hero Night')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();

    $defaultTips = [
        ['id' => 'crafted', 'x' => 68, 'y' => 46, 'title' => 'Crafted to Endure', 'text' => 'Super structures engineered to the Bangladesh National Building Code, with high thermal and sound insulation — architecture that ages beautifully over time.'],
        ['id' => 'light', 'x' => 33, 'y' => 60, 'title' => 'Light & Flow', 'text' => 'Rooftop pools, gardens and expansive openings maximise natural light while creating a seamless indoor–outdoor lifestyle.'],
        ['id' => 'sanctuary', 'x' => 52, 'y' => 78, 'title' => 'Your Private Sanctuary', 'text' => 'Almost 50% open space for green and water bodies — making each Borak address feel closer to a group of private homes than a standard building.'],
    ];

    // A saved `tips` list wins — even an empty one, which means the
    // editor deliberately cleared the pins. Only rows saved before the
    // repeater existed (no `tips` key at all) get the default trio.
    $tips = [];

    if (! array_key_exists('tips', $config ?? []) || ! is_array($config['tips'])) {
        $tips = $defaultTips;
    } else {
        foreach (array_values($config['tips']) as $index => $tip) {
            if (! is_array($tip)) {
                continue;
            }

            $title = trim((string) ($tip['title'] ?? ''));
            $text = trim((string) ($tip['text'] ?? ''));

            if ($title === '' || $text === '') {
                continue;
            }

            $tips[] = [
                'id' => isset($tip['id']) && trim((string) $tip['id']) !== '' ? (string) $tip['id'] : 'pin-'.($index + 1),
                'x' => max(0, min(100, (int) ($tip['x'] ?? 50))),
                'y' => max(0, min(100, (int) ($tip['y'] ?? 50))),
                'title' => $title,
                'text' => $text,
            ];
        }
    }
@endphp

<section id="hero-era" class="hero-era" data-hero-era data-pinned-progress data-header-theme="dark" data-section data-block-uuid="{{ $block->uuid }}">
    <div class="hero-era__sticky">
        <div class="hero-era__bg{{ $nightMedia !== null ? ' has-night-image' : '' }}" data-hero-era-bg>
            @if ($dayMedia !== null)
                <x-ui.image :media="$dayMedia" alt="Borak Park Valley — rooftop pool and landscaped terraces" loading="eager" fetchpriority="high" sizes="100vw" variant="original" data-hero-era-img class="hero-era__img hero-era__img--day" />
            @else
                <img src="{{ asset('images/park-valley-day.jpg') }}" width="2400" height="1485" alt="Borak Park Valley — rooftop pool and landscaped terraces" fetchpriority="high" data-hero-era-img class="hero-era__img hero-era__img--day">
            @endif
            @if ($nightMedia !== null)
                <x-ui.image :media="$nightMedia" alt="" loading="lazy" sizes="100vw" variant="original" data-hero-era-img class="hero-era__img hero-era__img--night" />
            @endif
            <div class="hero-era__night-tint" aria-hidden="true"></div>
            <div class="hero-era__night-glow" aria-hidden="true"></div>
            <div class="hero-era__grad-top" aria-hidden="true"></div>
            <div class="hero-era__grad-bot" aria-hidden="true"></div>
            <div class="hero-era__pins">
                @foreach ($tips as $tip)
                    <button type="button" class="hero-era__pin" style="left: {{ $tip['x'] }}%; top: {{ $tip['y'] }}%;" data-hero-pin="{{ $tip['id'] }}" aria-label="{{ $tip['title'] }}" aria-expanded="false">
                        <span class="hero-era__pin-pulse" aria-hidden="true"></span>
                        <span class="hero-era__pin-pulse" aria-hidden="true"></span>
                        <span class="hero-era__pin-dot" aria-hidden="true">+</span>
                    </button>
                @endforeach
            </div>
            @foreach ($tips as $tip)
                <div class="hero-era__tip" data-hero-tip="{{ $tip['id'] }}" style="{{ $tip['x'] > 60 ? 'right: calc('.(100 - $tip['x']).'% + 34px);' : 'left: calc('.$tip['x'].'% + 34px);' }} top: calc({{ $tip['y'] }}% - 28px);" role="dialog" aria-label="{{ $tip['title'] }}">
                    <button type="button" class="hero-era__tip-close" data-hero-tip-close aria-label="Close">×</button>
                    <h2 class="hero-era__tip-title">{{ $tip['title'] }}</h2>
                    <p class="hero-era__tip-text">{{ $tip['text'] }}</p>
                </div>
            @endforeach
        </div>
        <div class="hero-era__content">
            <p class="hero-era__top" data-reveal>
                <span>Since</span>
                <span class="hero-era__top-rule" aria-hidden="true"></span>
                <span>1991</span>
            </p>
            <div class="hero-era__logo">
                <h1 class="hero-era__h1" data-word-reveal aria-label="Borak Real Estate"><span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 340ms">BORAK</span></span></span> <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 410ms">REAL</span></span> <span class="word-mask"><span class="word-mask__inner" style="--word-delay: 480ms">ESTATE</span></span></span></h1>
                <p class="hero-era__script" data-reveal style="--reveal-delay: 350ms">Bangladesh</p>
            </div>
            <h2 class="hero-era__sub" data-reveal style="--reveal-delay: 500ms">
                <span>A place</span>
                <span class="hero-era__tabs" role="tablist" aria-label="Time of day">
                    <a href="#hero-era" role="tab" aria-selected="true" class="hero-era__tab is-active" data-hero-daynight="day">BY DAY</a>
                    <span class="hero-era__tabs-divider" aria-hidden="true"></span>
                    <a href="#hero-era" role="tab" aria-selected="false" class="hero-era__tab" data-hero-daynight="night">BY NIGHT</a>
                </span>
                <span>to call your own</span>
            </h2>
            <div class="hero-era__bottom" data-reveal style="--reveal-delay: 650ms">
                <a href="{{ route('projects.index') }}" class="hero-era__circle" data-magnetic aria-label="Explore our projects">
                    <span class="hero-era__circle-bg" aria-hidden="true"><span class="hero-era__circle-fill" aria-hidden="true"></span></span>
                    <span class="hero-era__circle-label">Explore our<br>projects</span>
                </a>
            </div>
        </div>
    </div>
</section>

