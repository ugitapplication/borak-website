<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $page = $page ?? null;
        $seoTitle = $page?->seoTitle() ?? config('site.seo.title', config('site.name', config('app.name')));
        $description = $page?->seoDescription() ?? config('site.seo.description');
        $canonicalUrl = $page?->canonicalUrl() ?? url('/');
        $ogType = $page?->slug === config('pages.home_slug') || $page === null ? 'website' : 'article';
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

    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @endif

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
