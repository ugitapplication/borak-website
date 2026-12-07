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
            <div class="page__content prose" data-reveal>
                {!! $page->renderedContent() !!}
            </div>
        </div>
    </section>
</article>
