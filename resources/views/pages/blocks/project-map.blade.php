{{--
    Project locations — every published project with coordinates,
    pinned on a map, in the ERA design language. The section sits
    between the notice strip and the Final CTA: cream background,
    a big Gloock display heading, the map full width edge to edge,
    and below it an always-visible interactive Locations list —
    each row flies the map to its pin and opens the popup, so the
    map is a showcase, not a lone box. Two engines, one data source:

    - With a Google Maps API key in site settings: the Google Maps
      JavaScript API (cooperative gestures, so it never traps the
      page scroll), with a desaturated style that matches the cream
      and sky palette.
    - Without a key: Leaflet over OpenStreetMap tiles — no key, no
      billing, the same pins straight from the project records,
      with the tile pane muted by CSS (see .project-map in
      motion.css).

    The engines form a fallback chain: if the Google map cannot run
    (blocked script, rejected key, billing or referrer problem, or a
    slow load), the section quietly switches to the OpenStreetMap
    engine instead of degrading. Either map loads lazily when the
    section approaches the viewport. Pins are the brand blue; a
    pin's popup carries the project's cover, name, location, status
    and page link. With no located projects the section renders
    nothing. No dome on this section: the notice strip directly
    above it is only ~70px tall, and a 7.5rem arch overlap would
    swallow it whole.
--}}
@php
    use App\Models\Media;

    $projects = \App\Models\Project::query()
        ->published()
        ->whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->with('coverReference.media')
        ->orderBy('display_order')
        ->orderBy('name')
        ->get();

    $apiKey = app(\App\Support\Settings\SettingsService::class)->googleMapsApiKey();
    $mediaUrls = app(\App\Support\Media\MediaUrlResolver::class);

    $markers = $projects->map(function (\App\Models\Project $project) use ($mediaUrls) {
        $cover = $project->coverReference?->media;
        $cover = $cover instanceof Media && $cover->isPublic() && $cover->isImage() ? $cover : null;

        return [
            'name' => $project->name,
            'lat' => (float) $project->latitude,
            'lng' => (float) $project->longitude,
            'location' => $project->locationSummary(),
            'status' => $project->project_status?->label(),
            'url' => $project->publicUrl(),
            'cover' => $cover !== null ? $mediaUrls->url($cover, 'thumb') : null,
            'mapsUrl' => filled($project->google_maps_url)
                ? $project->google_maps_url
                : 'https://www.google.com/maps?q='.(float) $project->latitude.','.(float) $project->longitude,
        ];
    })->values();
@endphp

@if ($projects->isNotEmpty())
    <section class="project-map bg-era-cream text-ink" data-block-uuid="{{ $block->uuid }}">
        <div class="site-container pt-24 md:pt-40">
            <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
            <div class="max-w-2xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-3 font-display text-[clamp(2.5rem,5vw,4.5rem)] uppercase leading-[1.02] tracking-[-0.02em] text-balance text-era-navy">
                    {{ $config['heading'] }}
                </h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-4 max-w-xl text-lg leading-8 text-muted">{{ $config['intro'] }}</p>
                @endif
            </div>

            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-muted">{{ $projects->count() }} {{ Str::plural('project', $projects->count()) }} on the map</p>
            </div>
        </div>

        <div class="mt-10 md:mt-14" data-reveal>
            <div
                id="project-map-{{ $block->uuid }}"
                class="project-map__canvas h-[420px] w-full bg-surface-subtle md:h-[540px]"
                role="application"
                aria-label="Map of project locations"
            ></div>
        </div>

        {{-- The Locations list is part of the section, not a fallback:
             it is always visible, and each row flies the map to its
             pin. If no map engine can run, the list still stands on
             its own — the map canvas is simply hidden. --}}
        <div class="site-container">
            <div class="pb-24 md:pb-32">
            <ul class="mt-10 divide-y divide-line border-y border-line md:mt-14">
                @foreach ($markers as $marker)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-2 py-6">
                        <div>
                            <button type="button" data-map-fly-to="{{ $loop->index }}" class="project-map__flyto group text-left">
                                <span class="font-serif text-2xl text-ink underline-offset-4 group-hover:underline">{{ $marker['name'] }}</span>
                                <span aria-hidden="true" class="ml-2 inline-block text-brand-600 transition-transform duration-300 group-hover:translate-x-1">&rarr;</span>
                            </button>
                            @if (filled($marker['location']))
                                <p class="mt-1 text-sm text-muted">{{ $marker['location'] }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                            @if (filled($marker['status']))
                                <span class="inline-flex h-7 items-center rounded-full border border-line px-3.5 text-[9px] font-bold uppercase tracking-[0.16em] text-ink">{{ $marker['status'] }}</span>
                            @endif
                            <a href="{{ $marker['url'] }}" class="text-sm font-semibold text-brand-600 underline-offset-4 hover:underline">View project</a>
                            <a href="{{ $marker['mapsUrl'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-brand-600 underline-offset-4 hover:underline">
                                View on Google Maps <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
            </div>
        </div>

        <noscript>
            <style>
                #project-map-{{ $block->uuid }} { display: none; }
            </style>
        </noscript>

        <script type="application/json" id="project-map-data-{{ $block->uuid }}">@json($markers)</script>

        <script>
            (function () {
                var canvas = document.getElementById('project-map-{{ $block->uuid }}');
                var dataEl = document.getElementById('project-map-data-{{ $block->uuid }}');
                if (!canvas || !dataEl) { return; }

                var googleReady = false;
                var googleStarted = false;
                var leafletStarted = false;
                var switchedToLeaflet = false;
                var leafletMap = null;
                var leafletMarkers = [];
                var googleMap = null;
                var googleInfo = null;
                var googleMarkers = [];
                var pendingFlyTo = null;
                var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                function showFallback() {
                    canvas.style.display = 'none';
                }

                function escapeHtml(value) {
                    return String(value)
                        .replace(/&/g, '&amp;')
                        .replace(/\u003c/g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                function popupHtml(item) {
                    var html = '\u003cdiv style="max-width:240px;font-family:\'Instrument Sans\',system-ui,sans-serif">';
                    if (item.cover) {
                        html += '\u003cimg src="' + escapeHtml(item.cover) + '" alt="" style="width:100%;height:120px;object-fit:cover;display:block;margin-bottom:10px">';
                    }
                    html += '\u003cp style="font-family:\'Gloock\',Georgia,serif;font-size:19px;line-height:1.2;font-weight:400;margin:0 0 4px;color:#231F20">' + escapeHtml(item.name) + '\u003c/p>';
                    if (item.location) {
                        html += '\u003cp style="font-size:13px;line-height:1.5;margin:0 0 2px;color:#77706F">' + escapeHtml(item.location) + '\u003c/p>';
                    }
                    if (item.status) {
                        html += '\u003cp style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;margin:0 0 10px;color:#0F298F">' + escapeHtml(item.status) + '\u003c/p>';
                    }
                    html += '\u003ca href="' + escapeHtml(item.url) + '" style="font-size:13px;font-weight:600;color:#0F298F">View project &rarr;\u003c/a>\u003c/div>';
                    return html;
                }

                function readMarkers() {
                    try {
                        return JSON.parse(dataEl.textContent || '[]');
                    } catch (error) {
                        return [];
                    }
                }

                function whenNearViewport(callback) {
                    if ('IntersectionObserver' in window) {
                        var observer = new IntersectionObserver(function (entries) {
                            if (entries[0].isIntersecting) {
                                observer.disconnect();
                                callback();
                            }
                        }, { rootMargin: '400px' });
                        observer.observe(canvas);
                    } else {
                        callback();
                    }
                }

                // A list row flies the map to its pin and opens the
                // popup. If the map has not loaded yet (it loads lazily
                // near the viewport), the engine is started now and the
                // flight runs once it is ready.
                function flyToIndex(index) {
                    var markers = readMarkers();
                    var item = markers[index];
                    if (!item) { return; }

                    if (leafletMap) {
                        if (reduceMotion) {
                            leafletMap.setView([item.lat, item.lng], 15);
                        } else {
                            leafletMap.flyTo([item.lat, item.lng], 15, { duration: 1.2 });
                        }
                        if (leafletMarkers[index]) { leafletMarkers[index].openPopup(); }
                        return;
                    }

                    if (googleMap && googleInfo) {
                        var position = { lat: item.lat, lng: item.lng };
                        if (reduceMotion) {
                            googleMap.setCenter(position);
                        } else {
                            googleMap.panTo(position);
                        }
                        googleMap.setZoom(15);
                        googleInfo.setContent(popupHtml(item));
                        googleInfo.open(googleMap, googleMarkers[index]);
                        return;
                    }

                    pendingFlyTo = index;
                    ensureMapLoaded();
                }

                function initLeafletMap() {
                    var markers = readMarkers();
                    var map = L.map(canvas, { scrollWheelZoom: false });
                    leafletMap = map;
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; \u003ca href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap\u003c/a> contributors'
                    }).addTo(map);
                    var pin = L.divIcon({
                        className: 'borak-map-pin',
                        html: '\u003csvg xmlns="http://www.w3.org/2000/svg" width="36" height="44" viewBox="0 0 36 44">\u003cpath d="M18 0C8.06 0 0 8.06 0 18c0 13.5 18 26 18 26s18-12.5 18-26C36 8.06 27.94 0 18 0z" fill="#0F298F"/>\u003ccircle cx="18" cy="18" r="7" fill="#ffffff"/>\u003c/svg>',
                        iconSize: [36, 44],
                        iconAnchor: [18, 44],
                        popupAnchor: [0, -40]
                    });
                    var points = [];

                    markers.forEach(function (item) {
                        points.push([item.lat, item.lng]);
                        var marker = L.marker([item.lat, item.lng], { icon: pin, title: item.name })
                            .addTo(map)
                            .bindPopup(popupHtml(item), { maxWidth: 260 });
                        leafletMarkers.push(marker);
                    });

                    if (points.length === 1) {
                        map.setView(points[0], 15);
                    } else if (points.length > 1) {
                        map.fitBounds(points, { padding: [48, 48] });
                    }

                    if (pendingFlyTo !== null) {
                        var pending = pendingFlyTo;
                        pendingFlyTo = null;
                        flyToIndex(pending);
                    }
                }

                function loadLeaflet() {
                    if (leafletStarted) { return; }
                    leafletStarted = true;

                    if (window.L) { initLeafletMap(); return; }
                    var css = document.createElement('link');
                    css.rel = 'stylesheet';
                    css.href = '{{ asset('vendor/leaflet/leaflet.css') }}';
                    document.head.appendChild(css);
                    var script = document.createElement('script');
                    script.src = '{{ asset('vendor/leaflet/leaflet.js') }}';
                    script.onload = function () {
                        if (window.L) { initLeafletMap(); } else { showFallback(); }
                    };
                    script.onerror = showFallback;
                    document.head.appendChild(script);
                }

                // A failed Google map must never leave the visitor worse
                // off than having no key at all: clear whatever partial
                // state Google left in the canvas and run the
                // OpenStreetMap engine in its place.
                function useLeafletInstead() {
                    if (googleReady || switchedToLeaflet) { return; }
                    switchedToLeaflet = true;
                    canvas.innerHTML = '';
                    loadLeaflet();
                }

                @if (filled($apiKey))
                    function ensureMapLoaded() {
                        loadGoogleApi();
                    }

                    function initGoogleMap() {
                        if (googleReady || switchedToLeaflet) { return; }
                        googleReady = true;

                        var markers = readMarkers();
                        var map = new google.maps.Map(canvas, {
                            gestureHandling: 'cooperative',
                            mapTypeControl: true,
                            streetViewControl: false,
                            fullscreenControl: true,
                            zoomControl: true,
                            // Desaturated ERA palette: cream land,
                            // sky-blue water, white roads; points of
                            // interest and transit hidden.
                            styles: [
                                { elementType: 'geometry', stylers: [{ color: '#f3f3ec' }] },
                                { elementType: 'labels.text.fill', stylers: [{ color: '#17233b' }] },
                                { elementType: 'labels.text.stroke', stylers: [{ color: '#f3f3ec' }] },
                                { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#c8d7e8' }] },
                                { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#ffffff' }] },
                                { featureType: 'road', elementType: 'labels.text.fill', stylers: [{ color: '#6b7280' }] },
                                { featureType: 'administrative', elementType: 'geometry', stylers: [{ color: '#d8d8ce' }] },
                                { featureType: 'poi', stylers: [{ visibility: 'off' }] },
                                { featureType: 'transit', stylers: [{ visibility: 'off' }] }
                            ]
                        });
                        googleMap = map;
                        var bounds = new google.maps.LatLngBounds();
                        googleInfo = new google.maps.InfoWindow();
                        var pin = {
                            url: 'data:image/svg+xml;utf8,' + encodeURIComponent('\u003csvg xmlns="http://www.w3.org/2000/svg" width="36" height="44" viewBox="0 0 36 44">\u003cpath d="M18 0C8.06 0 0 8.06 0 18c0 13.5 18 26 18 26s18-12.5 18-26C36 8.06 27.94 0 18 0z" fill="#0F298F"/>\u003ccircle cx="18" cy="18" r="7" fill="#ffffff"/>\u003c/svg>'),
                            scaledSize: new google.maps.Size(36, 44),
                            anchor: new google.maps.Point(18, 44)
                        };

                        markers.forEach(function (item) {
                            var position = { lat: item.lat, lng: item.lng };
                            bounds.extend(position);
                            var marker = new google.maps.Marker({ position: position, map: map, icon: pin, title: item.name });
                            googleMarkers.push(marker);
                            marker.addListener('click', function () {
                                googleInfo.setContent(popupHtml(item));
                                googleInfo.open(map, marker);
                            });
                        });

                        if (markers.length === 1) {
                            map.setCenter(bounds.getCenter());
                            map.setZoom(15);
                        } else if (markers.length > 1) {
                            map.fitBounds(bounds, 48);
                        }

                        if (pendingFlyTo !== null) {
                            var pending = pendingFlyTo;
                            pendingFlyTo = null;
                            flyToIndex(pending);
                        }
                    }

                    function loadGoogleApi() {
                        if (window.google && window.google.maps) { initGoogleMap(); return; }
                        if (googleStarted) { return; }
                        googleStarted = true;
                        // Google calls gm_authFailure when the key is
                        // rejected (bad key, billing off, referrer not
                        // allowed) — fall back instead of leaving
                        // Google's error box on the page.
                        window.gm_authFailure = useLeafletInstead;
                        window.__borakInitProjectMap = initGoogleMap;
                        var script = document.createElement('script');
                        script.src = 'https://maps.googleapis.com/maps/api/js?key={{ $apiKey }}&loading=async&callback=__borakInitProjectMap';
                        script.async = true;
                        script.defer = true;
                        script.onerror = useLeafletInstead;
                        document.head.appendChild(script);
                        window.setTimeout(function () {
                            if (!googleReady) { useLeafletInstead(); }
                        }, 8000);
                    }

                    whenNearViewport(loadGoogleApi);
                @else
                    function ensureMapLoaded() {
                        loadLeaflet();
                    }

                    whenNearViewport(loadLeaflet);
                @endif

                Array.prototype.forEach.call(document.querySelectorAll('[data-map-fly-to]'), function (button) {
                    button.addEventListener('click', function () {
                        flyToIndex(parseInt(button.getAttribute('data-map-fly-to'), 10));
                    });
                });
            })();
        </script>
    </section>
@endif
