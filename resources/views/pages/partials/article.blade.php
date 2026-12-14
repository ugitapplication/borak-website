@php
    // The body is one stored HTML document. DocumentOutline drops a body
    // heading that only repeats the hero title and returns the h2 list that
    // powers the "On this page" rail — the text itself stays CMS-owned.
    $outline = \App\Support\Pages\DocumentOutline::build(
        (string) $page->renderedContent(),
        $page->title,
    );

    $showOutline = count($outline['headings']) > 2;
@endphp

<article class="page">
    {{-- Corporate hero, the same treatment as the governance pages: deep
         navy, breadcrumbs, serif title, excerpt as the intro. Generic CMS
         pages have no hero-photo field, so there is no photograph here —
         the navy hero is the pattern's no-photo form, not a missing image. --}}
    <header class="page__header relative overflow-hidden bg-surface-dark text-on-dark">
        <div class="site-container relative">
            <div class="max-w-3xl py-14 md:py-20" data-reveal>
                <x-ui.breadcrumb class="breadcrumb--on-dark" :items="[
                    ['label' => 'Home', 'url' => url('/')],
                    ['label' => $page->title],
                ]" />

                <h1 class="mt-7 font-serif text-5xl leading-[1.05] font-normal text-balance md:text-6xl">{{ $page->title }}</h1>

                @if (filled($page->excerpt))
                    <p class="page__excerpt mt-5 max-w-xl text-lg leading-8 text-on-dark-muted">{{ $page->excerpt }}</p>
                @endif
            </div>
        </div>
    </header>

    <section class="section">
        <div class="site-container">
            {{-- No data-reveal on the body: a legal document runs thousands
                 of pixels deep, so gating it behind an entrance animation
                 only ever risks it staying hidden (the observer's ratio
                 threshold is unmeasurable on a target taller than the
                 viewport). Long-form reading starts visible. --}}
            <div class="page__layout{{ $showOutline ? ' page__layout--with-outline' : '' }}">
                @if ($showOutline)
                    <nav class="page__outline sticky-under-header" aria-labelledby="page-outline-title" data-page-outline>
                        <p class="page__outline-title" id="page-outline-title">On this page</p>

                        <ul class="page__outline-list">
                            @foreach ($outline['headings'] as $heading)
                                <li>
                                    <a class="page__outline-link" href="#{{ $heading['id'] }}">{{ $heading['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <div class="page__content prose">
                    {!! $outline['html'] !!}
                </div>
            </div>
        </div>
    </section>
</article>
