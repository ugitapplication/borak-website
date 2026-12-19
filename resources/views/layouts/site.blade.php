<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $page = $page ?? null;
        $seo = $seo ?? [];
        $settings = app(\App\Support\Settings\SettingsService::class);
        $seoTitle = $seo['title'] ?? $page?->seoTitle() ?? $settings->seoTitle();
        $description = $seo['description'] ?? $page?->seoDescription() ?? $settings->seoDescription();
        $canonicalUrl = $seo['canonical'] ?? $page?->canonicalUrl() ?? url('/');
        $ogType = $seo['og_type'] ?? ($page?->slug === config('pages.home_slug') || $page === null ? 'website' : 'article');
        $ogImage = $seo['og_image'] ?? null;
        $robots = $seo['robots'] ?? null;
        $structuredData = $seo['structured_data'] ?? [];

        if ($structuredData === []) {
            $structuredData = [app(\App\Support\Seo\SeoService::class)->organization()];
        }

        /*
         * The header is fixed and transparent over a page that opens with
         * a full-bleed hero image. Any other page gets the sticky solid
         * header. Never overlay on a draft preview: the preview banner
         * must stay visible above the header.
         */
        // A controller page that opens with its own photographic hero
        // (the contact page) may ask for the overlay header directly;
        // the block-page check below can only add to that, never undo it.
        $heroOverlay = $heroOverlay ?? false;

        if ($page !== null && ! ($preview ?? false) && $page->content_type === \App\Models\Page::CONTENT_TYPE_BLOCKS) {
            // The homepage's hero is resolved by type, not by editor
            // position, so dragging another block above it can no longer
            // break the overlay. Other block pages keep the first-block
            // check: their order is still the editor's.
            $heroBlock = $page->isHomepage()
                ? \App\Support\Pages\HomepageSections::heroBlock($page)
                : $page->blocks->first();

            // The ERA pinned hero always carries a photograph (bundled
            // Park Valley fallback), so it always overlays; the legacy
            // Direction B hero overlays only with a background image.
            $heroOverlay = $heroOverlay || ($heroBlock !== null
                && ($heroBlock->block_type === 'hero-era'
                    || ($heroBlock->block_type === 'hero'
                        && filled($heroBlock->config['background_media_id'] ?? null))));
        }
    @endphp

    <title>{{ $seoTitle }}</title>

    @if (filled($settings->faviconUrl()))
        <link rel="icon" href="{{ $settings->faviconUrl() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/borak-logo.svg') }}">
    @endif

    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif

    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">

    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif

    @if (filled($ogImage))
        <meta property="og:image" content="{{ $ogImage }}">

        @if (filled($seo['og_image_alt'] ?? null))
            <meta property="og:image:alt" content="{{ $seo['og_image_alt'] }}">
        @endif
    @endif

    <meta name="twitter:card" content="{{ filled($ogImage) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">

    @if ($description)
        <meta name="twitter:description" content="{{ $description }}">
    @endif

    @if (filled($ogImage))
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    {{-- Preload only the font weights used on the critical path. The woff2
        files are self-hosted in /public/fonts/borak with font-display: swap. --}}
    <link rel="preload" href="/fonts/borak/instrument-sans-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/borak/instrument-sans-600-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/borak/instrument-serif-400-normal.woff2" as="font" type="font/woff2" crossorigin>

    {{--
        ERA display type (Phase 1): Gloock (display serif), Archivo (sans),
        Great Vibes (script) — free Google Fonts, no Adobe licence. The
        body families stay self-hosted Instrument (fonts.css); these are
        display-only additions (--font-display / --font-script /
        --font-era-sans in tokens.css). CSP already allows
        fonts.googleapis.com (style) and fonts.gstatic.com (font).
    --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Gloock&family=Great+Vibes&display=swap" rel="stylesheet">

    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @elseif (filled($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif

    @foreach ($structuredData as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endforeach

    {{-- Synchronous: gates the scroll-reveal hidden state (see motion.css) so
        visitors without JS never see hidden content. Must run before paint. --}}
    <script>document.documentElement.classList.add('js');</script>

    {{-- Bundle-failure backstop: if app.js never runs (failed build, blocked
        script), un-hide [data-reveal] content and the hero photo after 3s
        (see the .reveal-fallback rules in motion.css). app.js cancels this
        timer on start by adding .js-ready, so a healthy load never
        triggers it. A <noscript> block is unnecessary: without JS the
        html.js gate above never applies, so nothing is hidden at all. --}}
    <script>
        window.__revealFallbackTimer = window.setTimeout(function () {
            if (!document.documentElement.classList.contains('js-ready')) {
                document.documentElement.classList.add('reveal-fallback');
            }
        }, 3000);
    </script>

    @if (filled($settings->googleAnalyticsMeasurementId()) && ! ($preview ?? false))
        {{--
            Google Analytics 4, loaded only after the visitor accepts
            cookies: the choice lives in localStorage under
            borak-cookie-consent (see the banner in app.js). Until an
            Accept, nothing is fetched from Google and nothing is
            tracked. The tag is injected by JavaScript so the consent
            check can run in the browser; app.js calls the same loader
            when the visitor accepts on this page.
        --}}
        <script>
            window.__borakAnalyticsId = @json($settings->googleAnalyticsMeasurementId());
            window.__borakLoadAnalytics = function () {
                if (window.__borakAnalyticsLoaded) {
                    return;
                }
                window.__borakAnalyticsLoaded = true;
                window.dataLayer = window.dataLayer || [];
                window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
                window.gtag('js', new Date());
                window.gtag('config', window.__borakAnalyticsId);
                var script = document.createElement('script');
                script.async = true;
                script.src = 'https://www.googletagmanager.com/gtag/js?id=' + window.__borakAnalyticsId;
                document.head.appendChild(script);
            };
            try {
                if (window.localStorage.getItem('borak-cookie-consent') === 'accepted') {
                    window.__borakLoadAnalytics();
                }
            } catch (error) {
                // Storage unavailable (private mode): wait for an
                // explicit Accept instead of tracking silently.
            }
        </script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
    @if (! ($preview ?? false))
        <x-site.loader />
    @endif

    <a class="skip-link" href="#main-content">Skip to content</a>

    @if ($preview ?? false)
        <div class="preview-banner">Draft preview — this page is not visible to the public.</div>
    @endif

    <x-site.header :overlay="$heroOverlay" />

    <x-site.scroll-rail />

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    <x-site.footer />

    <x-site.book-call-modal />

    <x-site.cookie-banner />

    @if (! ($preview ?? false))
        <x-site.popup-notice />
    @endif
</body>
</html>

