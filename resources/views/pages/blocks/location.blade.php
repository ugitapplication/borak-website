{{--
    Location — ERA horizontal scroll (Phase 4).

    A 420vh pinned section that scrolls sideways on desktop: concept
    panel → big place names (Banani / Gulshan / Baridhara) → a
    coastline SVG path that draws itself as you scroll, from Hazrat
    Shahjalal International Airport to Hatirjheel → the published
    projects that carry coordinates (the project-map data, merged
    here; no second map).

    CONTENT RULE: no drive times or distances anywhere — the
    reference template lists none, and none are invented here. The
    path sub-labels are real Borak project names from the CMS
    (Borak Mehnur, Acropolis, Borak Park Valley).

    Photograph: Media Library image titled "Location — Unique
    Heights", else the bundled Unique Heights photograph.

    Motion: the section is 420vh with a sticky 100vh stage on
    desktop; a small script maps scroll progress to the track
    translate and the path draw. On mobile (≤1023px) and under
    prefers-reduced-motion the pin is off: the panels stack, the
    path is fully drawn, everything is visible, no JS needed.
    Visibility never depends on JS — without it the panels stay
    stacked and readable.
--}}
@php
    use App\Models\Media;
    use App\Models\Project;

    $locationMedia = Media::query()
        ->where('title', 'Location — Unique Heights')
        ->where('category', Media::CATEGORY_IMAGE)
        ->where('visibility', Media::VISIBILITY_PUBLIC)
        ->first();

    $locatedProjects = Project::query()
        ->published()
        ->whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->orderBy('display_order')
        ->orderBy('name')
        ->get();

    $pathPoints = [
        ['x' => 120, 'y' => 300, 'name' => 'Hazrat Shahjalal', 'sub' => 'International Airport', 'n' => '01'],
        ['x' => 620, 'y' => 190, 'name' => 'Banani', 'sub' => 'Borak Mehnur', 'n' => '02'],
        ['x' => 1150, 'y' => 330, 'name' => 'Gulshan-2', 'sub' => 'Acropolis', 'n' => '03'],
        ['x' => 1680, 'y' => 170, 'name' => 'Baridhara', 'sub' => 'Borak Park Valley', 'n' => '04'],
        ['x' => 2200, 'y' => 300, 'name' => 'Hatirjheel', 'sub' => 'Rampura · BTV', 'n' => '05'],
    ];

    $pathD = 'M120 300 C370 300, 370 190, 620 190 C885 190, 885 330, 1150 330 C1415 330, 1415 170, 1680 170 C1940 170, 1940 300, 2200 300';
@endphp

<section id="location-{{ $block->uuid }}" class="location-era bg-era-cream pb-16 text-ink" data-location data-arch data-pinned-progress data-header-theme="light" data-block-uuid="{{ $block->uuid }}">
    <div class="location-era__area">
        <div class="location-era__sticky">
            <div class="location-era__track" data-location-track>
                <div class="location-era__panel location-era__panel--concept" data-location-panel="concept">
                    <div>
                        <p class="u-eyebrow" data-reveal>The concept</p>
                        <h3 class="location-era__lead font-serif text-lede leading-snug text-balance" data-reveal>Borak Real Estate is a boutique developer of landmark residences and commercial addresses, designed around privacy, wellbeing and timeless urban living.</h3>
                        <p class="mx-auto mt-8 max-w-md leading-relaxed text-muted" data-reveal>Inspired by the ambition of a modern Dhaka, each project combines contemporary architecture with warm materials, generous landscaping and carefully curated spaces.</p>
                    </div>
                </div>

                <div class="location-era__panel location-era__panel--intro" data-location-panel="intro">
                    <p class="location-era__intro-cap u-eyebrow" data-reveal>Bangladesh</p>
                    <div class="location-era__intro-title">
                        <h2 class="font-serif text-display font-normal leading-[0.86] text-ink" data-word-reveal aria-label="Banani, Gulshan, Baridhara">
                            <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 0ms">Banani</span></span></span>
                            <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 120ms">Gulshan</span></span></span>
                            <span class="block"><span class="word-mask"><span class="word-mask__inner" style="--word-delay: 240ms">Baridhara</span></span></span>
                        </h2>
                    </div>
                    <div class="location-era__intro-img overflow-hidden bg-surface-subtle" data-reveal>
                        @if ($locationMedia !== null)
                            <x-ui.image :media="$locationMedia" alt="Unique Heights, Dhaka" loading="lazy" decoding="async" sizes="(max-width: 1024px) 100vw, 40vw" class="h-full w-full object-cover" />
                        @else
                            <img src="{{ asset('images/location-unique-heights.jpg') }}" width="766" height="617" alt="Unique Heights, Dhaka" loading="lazy" decoding="async" class="h-full w-full object-cover">
                        @endif
                    </div>
                    <div class="location-era__intro-desc">
                        <h3 class="font-serif text-xl text-ink" data-reveal>The addresses that define Dhaka</h3>
                        <p class="mt-4 leading-relaxed text-muted" data-reveal>Surrounded by embassies, international schools, parks and established lifestyle destinations, our projects combine privacy with effortless connectivity to everything essential for city living. A location designed not around movement — but around returning.</p>
                    </div>
                </div>

                <div class="location-era__panel location-era__panel--path" data-location-panel="path">
                    <p class="u-eyebrow" data-reveal>From the airport to your address</p>
                    <div class="location-era__path">
                        <svg viewBox="0 0 2400 500" preserveAspectRatio="none" role="img" aria-label="Route from Hazrat Shahjalal International Airport through Banani, Gulshan-2 and Baridhara to Hatirjheel">
                            <path d="{{ $pathD }}" fill="none" stroke="rgba(23,35,59,0.18)" stroke-width="1.5" vector-effect="non-scaling-stroke" />
                            <path d="{{ $pathD }}" fill="none" stroke="#0F298F" stroke-width="2" vector-effect="non-scaling-stroke" pathLength="1" stroke-dasharray="1" stroke-dashoffset="0" data-location-draw />
                            @foreach ($pathPoints as $point)
                                @php
                                    $below = $point['y'] >= 250;
                                    $ty = $below ? $point['y'] + 46 : $point['y'] - 74;
                                    $stemFrom = $below ? $point['y'] + 12 : $point['y'] - 12;
                                    $stemTo = $below ? $point['y'] + 34 : $point['y'] - 34;
                                @endphp
                                <g>
                                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="7" fill="#f3f3ec" stroke="#17233b" stroke-width="1.5" />
                                    <line x1="{{ $point['x'] }}" y1="{{ $stemFrom }}" x2="{{ $point['x'] }}" y2="{{ $stemTo }}" stroke="#17233b" stroke-width="1" />
                                    <text x="{{ $point['x'] }}" y="{{ $ty }}" text-anchor="middle" class="location-era__path-num">{{ $point['n'] }}</text>
                                    <text x="{{ $point['x'] }}" y="{{ $ty + 24 }}" text-anchor="middle" class="location-era__path-label">{{ $point['name'] }}</text>
                                    <text x="{{ $point['x'] }}" y="{{ $ty + 44 }}" text-anchor="middle" class="location-era__path-label is-muted">{{ $point['sub'] }}</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                    {{-- Stacked fallback: on mobile and under reduced-motion the
                         wide SVG is hidden and this numbered list carries the
                         same five places instead. --}}
                    <ol class="location-era__path-list">
                        @foreach ($pathPoints as $point)
                            <li>
                                <span class="location-era__path-num">{{ $point['n'] }}</span>
                                <span class="location-era__path-name">{{ $point['name'] }}</span>
                                <span class="location-era__path-sub">{{ $point['sub'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if ($locatedProjects->isNotEmpty())
                    <div class="location-era__panel location-era__panel--projects" data-location-panel="projects">
                        <div>
                            <p class="u-eyebrow" data-reveal>Project locations</p>
                            <h3 class="mt-6 font-serif text-display font-normal text-ink" data-reveal>Where our projects stand</h3>
                            <ul class="mt-10 space-y-4">
                                @foreach ($locatedProjects as $project)
                                    <li data-reveal>
                                        <a href="{{ $project->publicUrl() }}" class="group flex items-baseline gap-4 border-b border-line pb-4">
                                            <span class="font-serif text-2xl text-ink group-hover:text-brand">{{ $project->name }}</span>
                                            <span class="text-sm text-muted">{{ $project->locationSummary() }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            var section = document.getElementById('location-{{ $block->uuid }}');
            if (!section) { return; }

            var track = section.querySelector('[data-location-track]');
            var draw = section.querySelector('[data-location-draw]');
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var desktop = window.matchMedia('(min-width: 1024px)').matches;

            // Mobile and reduced motion: the CSS stacks the panels and
            // the path is fully drawn — nothing to drive.
            if (reducedMotion || !desktop || !track) { return; }

            // The pinned layout only applies with JS running: without
            // it the panels stay stacked and readable.
            section.classList.add('location-era--js');

            var ticking = false;

            function update() {
                ticking = false;
                var rect = section.getBoundingClientRect();
                var total = rect.height - window.innerHeight;
                var progress = total > 0
                    ? Math.min(1, Math.max(0, -rect.top / total))
                    : 0;
                var max = Math.max(0, track.scrollWidth - window.innerWidth);
                track.style.transform = 'translate3d(' + (-progress * max).toFixed(2) + 'px,0,0)';
                if (draw) {
                    // The path draws during the second half of the
                    // section's travel (template behaviour).
                    draw.style.strokeDashoffset = Math.max(0, 1 - Math.max(0, (progress - 0.45) / 0.5)).toFixed(3);
                }
            }

            function schedule() {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(update);
                }
            }

            window.addEventListener('scroll', schedule, { passive: true });
            window.addEventListener('resize', schedule);
            update();
        })();
    </script>
</section>
