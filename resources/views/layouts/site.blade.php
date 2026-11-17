<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $page = $page ?? null;
        $seo = $seo ?? [];
        $seoTitle = $seo['title'] ?? $page?->seoTitle() ?? config('site.seo.title', config('site.name', config('app.name')));
        $description = $seo['description'] ?? $page?->seoDescription() ?? config('site.seo.description');
        $canonicalUrl = $seo['canonical'] ?? $page?->canonicalUrl() ?? url('/');
        $ogType = $seo['og_type'] ?? ($page?->slug === config('pages.home_slug') || $page === null ? 'website' : 'article');
        $ogImage = $seo['og_image'] ?? null;
        $robots = $seo['robots'] ?? null;
        $structuredData = $seo['structured_data'] ?? [];
    @endphp

    <title>{{ $seoTitle }}</title>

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

    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @elseif (filled($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif

    @foreach ($structuredData as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endforeach

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
    <a class="skip-link" href="#main-content">Skip to content</a>

    @if ($preview ?? false)
        <div class="preview-banner">Draft preview — this page is not visible to the public.</div>
    @endif

    <x-site.header />

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    <x-site.footer />
</body>
</html>
