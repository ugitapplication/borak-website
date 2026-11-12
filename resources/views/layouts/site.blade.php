<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $page->seoTitle() }}</title>

    @php($description = $page->seoDescription())

    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif

    <link rel="canonical" href="{{ $page->canonicalUrl() }}">

    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $page->seoTitle() }}">
    <meta property="og:url" content="{{ $page->canonicalUrl() }}">

    @if ($description)
        <meta property="og:description" content="{{ $description }}">
    @endif

    @if ($preview ?? false)
        <meta name="robots" content="noindex, nofollow">
    @endif

    <style>
        :root {
            color-scheme: light;
            --borak-ink: #1d2430;
            --borak-muted: #5b6472;
            --borak-line: #e4e7ec;
            --borak-accent: #9a6b2f;
            --borak-bg: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--borak-bg);
            color: var(--borak-ink);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
            line-height: 1.65;
        }

        .container {
            width: min(100% - 3rem, 52rem);
            margin: 0 auto;
            padding: 4rem 0;
        }

        .container--wide {
            width: min(100% - 3rem, 76rem);
        }

        .page__header {
            border-bottom: 1px solid var(--borak-line);
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
        }

        .page__header h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            line-height: 1.15;
            margin: 0;
        }

        .page__excerpt {
            color: var(--borak-muted);
            font-size: 1.125rem;
            margin: 1rem 0 0;
        }

        .page__content :is(h2, h3) {
            line-height: 1.25;
            margin-top: 2.5rem;
        }

        .page__content a {
            color: var(--borak-accent);
        }

        .page__content img {
            height: auto;
            max-width: 100%;
        }

        .page__content blockquote {
            border-left: 3px solid var(--borak-accent);
            color: var(--borak-muted);
            margin: 2rem 0;
            padding-left: 1.25rem;
        }

        .preview-banner {
            background: #fff4d6;
            border-bottom: 1px solid #e9c46a;
            color: #6b4e00;
            font-size: 0.875rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            padding: 0.65rem 1rem;
            text-align: center;
        }
    </style>
</head>
<body>
    @if ($preview ?? false)
        <div class="preview-banner">Draft preview — this page is not visible to the public.</div>
    @endif

    <main>
        @yield('content')
    </main>
</body>
</html>
