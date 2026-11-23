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
        $heroOverlay = false;

        if ($page !== null && ! ($preview ?? false) && $page->content_type === \App\Models\Page::CONTENT_TYPE_BLOCKS) {
            $firstBlock = $page->blocks->first();
            $heroOverlay = $firstBlock !== null
                && $firstBlock->block_type === 'hero'
                && filled($firstBlock->config['background_media_id'] ?? null);
        }
    @endphp

    <title>{{ $seoTitle }}</title>

    @if (filled($settings->faviconUrl()))
        <link rel="icon" href="{{ $settings->faviconUrl() }}">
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

    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @elseif (filled($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif

    @foreach ($structuredData as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endforeach

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased @if (! ($preview ?? false)) pb-16 sm:pb-0 @endif">
    @if (! ($preview ?? false))
        <x-site.loader />
    @endif

    <a class="skip-link" href="#main-content">Skip to content</a>

    @if ($preview ?? false)
        <div class="preview-banner">Draft preview — this page is not visible to the public.</div>
    @endif

    <x-site.header :overlay="$heroOverlay" />

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    <x-site.footer />

    {{-- Sticky mobile call-to-action (public pages only, never on preview).
        Call uses the primary phone from site settings when one is set;
        Enquire goes to the contact/enquiry form. There is no WhatsApp
        action: no WhatsApp number has been supplied (decision Q8). --}}
    @if (! ($preview ?? false))
        <div class="fixed inset-x-0 bottom-0 z-40 flex gap-2 border-t border-line bg-surface px-3 py-2 sm:hidden" role="navigation" aria-label="Quick actions">
            @if (filled($settings->primaryPhone()))
                <a
                    href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $settings->primaryPhone()) }}"
                    class="flex min-h-11 flex-1 items-center justify-center border border-accent bg-accent px-4 text-sm font-medium text-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                >Call</a>
            @endif
            <a
                href="{{ route('contact') }}"
                class="flex min-h-11 flex-1 items-center justify-center border border-line bg-surface px-4 text-sm font-medium text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >Enquire</a>
        </div>
    @endif
</body>
</html>
