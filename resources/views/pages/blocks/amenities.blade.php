{{--
    Amenities — ERA pinned tabs (Phase 4).

    A pinned section whose background photograph swaps as you scroll
    through five amenity tabs. DATA RULE: when the CMS holds two or
    more active Amenity rows, those render (name + description); the
    CMS holds only one test row today ("Rooftop Pool Test"), so the
    section falls back to the reference template's five — Gated
    community / Swimming pool / Parking area / Gym & wellness /
    Landscaping — as CLEARLY-MARKED PLACEHOLDER copy. The placeholder
    descriptions state facilities that are NOT verified for Borak
    (rooftop pool, gymnasium, "almost 50% open space") and must be
    approved or replaced before go-live. Photographs are Media
    Library images titled "Amenities — …", else the bundled
    photographs (placeholders).

    Motion: the section is (n+1)*100vh with a sticky 100vh stage on
    desktop; scroll progress picks the active tab and swaps the
    background. Tabs are clickable (they scroll to their position).
    On mobile (≤1023px) and under prefers-reduced-motion the pin is
    off: the five amenities stack as cards, fully visible, no JS
    needed. Visibility never depends on JS.
--}}
@php
    use App\Models\Amenity;
    use App\Models\Media;

    $cmsAmenities = Amenity::query()
        ->active()
        ->orderBy('display_order')
        ->orderBy('name')
        ->get();

    $placeholders = [
        [
            'title' => 'Gated community',
            'desc' => 'Instead of corridors, walking paths connect the residences — making each Borak address feel closer to a group of private homes than a standard apartment building.',
            'media_title' => 'Amenities — Gated Community',
            'fallback' => 'images/amenities-gated.jpg',
            'fallback_width' => 1176,
            'fallback_height' => 1600,
            'fallback_alt' => 'Landscaped residence',
        ],
        [
            'title' => 'Swimming pool',
            'desc' => 'Rooftop swimming pool, gymnasium, protected children’s play area, party lounge and grand hall — all reserved for residents and their guests.',
            'media_title' => 'Amenities — Swimming Pool',
            'fallback' => 'images/park-valley-day.jpg',
            'fallback_width' => 2400,
            'fallback_height' => 1350,
            'fallback_alt' => 'Borak Park Valley',
        ],
        [
            'title' => 'Parking area',
            'desc' => 'Multi-level basements and dedicated parking. Borak pioneered the intelligent commercial complex with multi-level basements in the heart of Dhaka.',
            'media_title' => 'Amenities — Parking Area',
            'fallback' => 'images/amenities-parking.jpg',
            'fallback_width' => 1920,
            'fallback_height' => 1281,
            'fallback_alt' => 'Multi-level basement parking',
        ],
        [
            'title' => 'Gym & wellness',
            'desc' => 'Designed exclusively for residents and their guests, the amenities at Borak encourage a slower and more balanced lifestyle in the middle of the city.',
            'media_title' => 'Amenities — Gym & Wellness',
            'fallback' => 'images/amenities-gym.jpg',
            'fallback_width' => 1920,
            'fallback_height' => 1281,
            'fallback_alt' => 'Gym and wellness',
        ],
        [
            'title' => 'Landscaping',
            'desc' => 'Almost 50% open space for green and water bodies, with rooftop gardens and patios that soften the architecture and connect the residences to their environment.',
            'media_title' => 'Amenities — Landscaping',
            'fallback' => 'images/amenities-landscaping.jpg',
            'fallback_width' => 575,
            'fallback_height' => 575,
            'fallback_alt' => 'Landscaped gardens',
        ],
    ];

    $useCms = $cmsAmenities->count() >= 2;

    if ($useCms) {
        // CMS rows provide the words; the photographs stay the
        // bundled placeholders by index until amenity photographs
        // exist in the CMS (Amenity has no photograph field yet).
        $items = $cmsAmenities->values()->map(function (Amenity $amenity, int $index) use ($placeholders) {
            $placeholder = $placeholders[$index % count($placeholders)];

            return [
                'title' => $amenity->name,
                'desc' => filled($amenity->description) ? $amenity->description : $placeholder['desc'],
                'media_title' => $placeholder['media_title'],
                'fallback' => $placeholder['fallback'],
                'fallback_width' => $placeholder['fallback_width'],
                'fallback_height' => $placeholder['fallback_height'],
                'fallback_alt' => $placeholder['fallback_alt'],
            ];
        })->all();
    } else {
        $items = $placeholders;
    }

    foreach ($items as $index => $item) {
        $items[$index]['media'] = Media::query()
            ->where('title', $item['media_title'])
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->first();
    }
@endphp

<section id="amenities-{{ $block->uuid }}" class="amenities-era bg-era-navy pb-48 text-on-dark" data-amenities data-arch data-pinned-progress data-header-theme="dark" data-block-uuid="{{ $block->uuid }}">
    <div class="amenities-era__area" style="--amenities-count: {{ count($items) }}">
        <div class="amenities-era__sticky">
            @foreach ($items as $index => $item)
                <article class="amenities-era__card{{ $index === 0 ? ' is-active' : '' }}" data-amenities-card="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                    <div class="amenities-era__media overflow-hidden bg-surface-subtle">
                        @if ($item['media'] !== null)
                            <x-ui.image :media="$item['media']" alt="{{ $item['fallback_alt'] }}" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 100vw" />
                        @else
                            <img src="{{ asset($item['fallback']) }}" width="{{ $item['fallback_width'] }}" height="{{ $item['fallback_height'] }}" alt="{{ $item['fallback_alt'] }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <div class="amenities-era__text">
                        <h3 class="amenities-era__title font-serif text-display font-normal text-balance" data-reveal>{{ $item['title'] }}</h3>
                        <p class="amenities-era__desc" data-reveal>{{ $item['desc'] }}</p>
                    </div>
                </article>
            @endforeach

            <div class="amenities-era__scrim" aria-hidden="true"></div>

            <div class="amenities-era__chrome">
                <div class="amenities-era__tabs" role="tablist" aria-label="Amenities">
                    @foreach ($items as $index => $item)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                            class="amenities-era__tab{{ $index === 0 ? ' is-active' : '' }}"
                            data-amenities-tab="{{ $index }}"
                        >{{ $item['title'] }}</button>
                    @endforeach
                    <span class="amenities-era__hilight" data-amenities-hilight aria-hidden="true"></span>
                </div>
                <a href="{{ route('contact') }}" class="amenities-era__book" data-book-call-open>Book a call now</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('amenities-{{ $block->uuid }}');
            if (!section) { return; }

            var cards = Array.prototype.slice.call(section.querySelectorAll('[data-amenities-card]'));
            var tabs = Array.prototype.slice.call(section.querySelectorAll('[data-amenities-tab]'));
            var hilight = section.querySelector('[data-amenities-hilight]');
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var desktop = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile and reduced motion: the CSS stacks the five
            // amenities as cards, fully visible — nothing to swap.
            if (reducedMotion || !desktop) { return; }

            // The pinned layout only applies with JS running: without
            // it the cards stay stacked and readable.
            section.classList.add('amenities-era--js');

            var active = 0;

            function show(index) {
                index = Math.min(cards.length - 1, Math.max(0, index));
                if (index === active) { return; }
                active = index;

                cards.forEach(function (card, i) {
                    card.classList.toggle('is-active', i === index);
                    card.setAttribute('aria-hidden', i === index ? 'false' : 'true');
                });
                tabs.forEach(function (tab, i) {
                    tab.classList.toggle('is-active', i === index);
                    tab.setAttribute('aria-selected', i === index ? 'true' : 'false');
                });
                placeHilight();
            }

            function placeHilight() {
                var tab = tabs[active];
                if (!hilight || !tab) { return; }
                hilight.style.width = tab.offsetWidth + 'px';
                hilight.style.transform = 'translate3d(' + tab.offsetLeft + 'px,0,0)';
            }

            var ticking = false;

            function update() {
                ticking = false;
                var rect = section.getBoundingClientRect();
                var total = rect.height - window.innerHeight;
                var progress = total > 0
                    ? Math.min(1, Math.max(0, -rect.top / total))
                    : 0;
                show(Math.min(cards.length - 1, Math.floor(progress * cards.length)));
            }

            function schedule() {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(update);
                }
            }

            window.addEventListener('scroll', schedule, { passive: true });
            window.addEventListener('resize', function () { schedule(); placeHilight(); });
            update();
            placeHilight();

            tabs.forEach(function (tab, i) {
                tab.addEventListener('click', function () {
                    var rect = section.getBoundingClientRect();
                    var total = rect.height - window.innerHeight;
                    var target = section.getBoundingClientRect().top + window.scrollY + (total * (i + 0.5)) / cards.length;
                    window.scrollTo({ top: target, behavior: reducedMotion ? 'auto' : 'smooth' });
                });
            });
        })();
    </script>
</section>
