{{--
    Blocks template.

    For pages composed entirely of blocks: the blocks render through the
    shared PageContentRenderer/BlockRenderer pipeline without the article
    wrapper or an automatic page header, so the first block (usually a
    Hero) provides the page's single main heading and sections run full
    width, exactly as composed. HTML-mode pages keep the article layout.
--}}
@if ($page->content_type === \App\Models\Page::CONTENT_TYPE_BLOCKS)
    {{-- The wrapper scopes story-page presentation (e.g. the stepped-back
         mobile hero) to blocks-template pages only. --}}
    <div class="blocks-template">
        {!! $page->renderedContent() !!}
    </div>
@else
    <div class="container">
        @include('pages.partials.article', ['page' => $page])
    </div>
@endif
