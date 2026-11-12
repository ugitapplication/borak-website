<article class="page">
    <header class="page__header">
        <h1>{{ $page->title }}</h1>

        @if (filled($page->excerpt))
            <p class="page__excerpt">{{ $page->excerpt }}</p>
        @endif
    </header>

    <div class="page__content">
        {!! $page->renderedContent() !!}
    </div>
</article>
