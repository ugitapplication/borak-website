{{--
    Project locations — every published project with coordinates,
    pinned on a map. The section closes the homepage, directly
    before the footer: its header keeps the site container's line,
    while the map itself runs full width, edge to edge. Two engines,
    one data source:

    - With a Google Maps API key in site settings: the Google Maps
      JavaScript API (cooperative gestures, so it never traps the
      page scroll).
    - Without a key: Leaflet over OpenStreetMap tiles — no key, no
      billing, the same pins straight from the project records.

    The engines form a fallback chain: if the Google map cannot run
    (blocked script, rejected key, billing or referrer problem, or a
    slow load), the section quietly switches to the OpenStreetMap
    engine instead of degrading, and only if that fails too does it
    show the location list. Either map loads lazily when the section
    approaches the viewport. Pins are the brand blue; a pin's popup
    carries the project's cover, name, location, status and page
    link. With no located projects the section renders nothing.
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
    <section data-block-uuid="{{ $block->uuid }}">
        <div class="site-container pt-16 md:pt-24">
            <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
            <div class="max-w-2xl">
                @if (filled($config['eyebrow'] ?? null))
                    <p class="u-eyebrow">{{ $config['eyebrow'] }}</p>
                @endif

                <h2 data-reveal="blur" class="mt-3 font-serif text-display font-normal text-balance text-ink">
                    {{ $config['heading'] }}
                </h2>

                @if (filled($config['intro'] ?? null))
                    <p class="mt-4 max-w-xl text-lg leading-8 text-muted">{{ $config['intro'] }}</p>
                @endif
            </div>

            <p class="text-sm text-muted">{{ $projects->count() }} {{ Str::plural('project', $projects->count()) }} on the map</p>
            </div>
        </div>

        <div class="mt-10" data-reveal>
            <div
                id="project-map-{{ $block->uuid }}"
                class="h-[420px] w-full bg-surface-subtle md:h-[540px]"
                role="application"
                aria-label="Map of project locations"
            ></div>
        </div>

        {{-- The location list is the last-resort fallback: it is
             revealed when no map engine can run, and shown outright
             without JavaScript. --}}
        <div class="site-container">
            <div id="project-map-fallback-{{ $block->uuid }}" hidden class="pb-16 md:pb-24">
            <ul class="mt-10 divide-y divide-line border-y border-line">
                @foreach ($markers as $marker)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-1 py-4">
                        <div>
                            <a href="{{ $marker['url'] }}" class="font-serif text-xl text-ink underline-offset-4 hover:underline">{{ $marker['name'] }}</a>
                            @if (filled($marker['location']))
                                <p class="mt-0.5 text-sm text-muted">{{ $marker['location'] }}</p>
                            @endif
                        </div>
                        <a href="{{ $marker['mapsUrl'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-brand-600 underline-offset-4 hover:underline">
                            View on Google Maps <span aria-hidden="true">&rarr;</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            </div>
        </div>

        <noscript>
            <style>
                #project-map-{{ $block->uuid }} { display: none; }
                #project-map-fallback-{{ $block->uuid }} { display: block; }
            </style>
        </noscript>

        <script type="application/json" id="project-map-data-{{ $block->uuid }}">@json($markers)</script>

        <script>
            (function () {
                var canvas = document.getElementById('project-map-{{ $block->uuid }}');
                var dataEl = document.getElementById('project-map-data-{{ $block->uuid }}');
                var fallback = document.getElementById('project-map-fallback-{{ $block->uuid }}');
                if (!canvas || !dataEl) { return; }

                var googleReady = false;
                var leafletStarted = false;
                var switchedToLeaflet = false;

                function showFallback() {
                    canvas.style.display = 'none';
                    if (fallback) { fallback.hidden = false; }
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
                    var html = '\u003cdiv style="max-width:240px;font-family:inherit">';
                    if (item.cover) {
                        html += '\u003cimg src="' + escapeHtml(item.cover) + '" alt="" style="width:100%;height:120px;object-fit:cover;display:block;margin-bottom:10px">';
                    }
                    html += '\u003cp style="font-size:16px;font-weight:600;margin:0 0 2px;color:#231F20">' + escapeHtml(item.name) + '\u003c/p>';
                    if (item.location) {
                        html += '\u003cp style="font-size:13px;margin:0 0 2px;color:#77706F">' + escapeHtml(item.location) + '\u003c/p>';
                    }
                    if (item.status) {
                        html += '\u003cp style="font-size:12px;margin:0 0 8px;color:#0F298F">' + escapeHtml(item.status) + '\u003c/p>';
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

                function initLeafletMap() {
                    var markers = readMarkers();
                    var map = L.map(canvas, { scrollWheelZoom: false });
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
                        L.marker([item.lat, item.lng], { icon: pin, title: item.name })
                            .addTo(map)
                            .bindPopup(popupHtml(item), { maxWidth: 260 });
                    });

                    if (points.length === 1) {
                        map.setView(points[0], 15);
                    } else if (points.length > 1) {
                        map.fitBounds(points, { padding: [48, 48] });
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
                    function initGoogleMap() {
                        if (googleReady || switchedToLeaflet) { return; }
                        googleReady = true;

                        var markers = readMarkers();
                        var map = new google.maps.Map(canvas, {
                            gestureHandling: 'cooperative',
                            mapTypeControl: true,
                            streetViewControl: false,
                            fullscreenControl: true,
                            zoomControl: true
                        });
                        var bounds = new google.maps.LatLngBounds();
                        var info = new google.maps.InfoWindow();
                        var pin = {
                            url: 'data:image/svg+xml;utf8,' + encodeURIComponent('\u003csvg xmlns="http://www.w3.org/2000/svg" width="36" height="44" viewBox="0 0 36 44">\u003cpath d="M18 0C8.06 0 0 8.06 0 18c0 13.5 18 26 18 26s18-12.5 18-26C36 8.06 27.94 0 18 0z" fill="#0F298F"/>\u003ccircle cx="18" cy="18" r="7" fill="#ffffff"/>\u003c/svg>'),
                            scaledSize: new google.maps.Size(36, 44),
                            anchor: new google.maps.Point(18, 44)
                        };

                        markers.forEach(function (item) {
                            var position = { lat: item.lat, lng: item.lng };
                            bounds.extend(position);
                            var marker = new google.maps.Marker({ position: position, map: map, icon: pin, title: item.name });
                            marker.addListener('click', function () {
                                info.setContent(popupHtml(item));
                                info.open(map, marker);
                            });
                        });

                        if (markers.length === 1) {
                            map.setCenter(bounds.getCenter());
                            map.setZoom(15);
                        } else if (markers.length > 1) {
                            map.fitBounds(bounds, 48);
                        }
                    }

                    function loadGoogleApi() {
                        if (window.google && window.google.maps) { initGoogleMap(); return; }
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
                    whenNearViewport(loadLeaflet);
                @endif
            })();
        </script>
    </section>
@endif
