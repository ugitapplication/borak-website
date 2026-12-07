{{--
    Homepage template.

    Blocks mode is authoritative: blocks render through the shared
    PageContentRenderer/BlockRenderer pipeline without the legacy article
    wrapper or the automatic featured strip. A Hero-first composition
    therefore produces the page's single main heading.

    The section order is FIXED in code (App\Support\Pages\HomepageSections)
    — Hero, Search, Company introduction, Company history, Featured
    projects, Three doors, What the company does, Leadership, Investor notice,
    Contact, Project locations — not the editor's block order. Content stays in admin: edit a section's
    block, or turn it off with its "Visible on the page" toggle. A new
    section is one registry line plus its block type; unregistered blocks
    still render, appended after the fixed sections.

    HTML mode preserves the original article + featured strip for existing
    content.
--}}
@if ($page->content_type === \App\Models\Page::CONTENT_TYPE_BLOCKS)
    @php
        $homepageHtml = $page->renderedContent()->toHtml();
        $hasRenderableContent = trim(strip_tags($homepageHtml)) !== ''
            || str_contains($homepageHtml, '<img');
    @endphp

    <div class="page--home">
        @if ($hasRenderableContent)
            {!! $homepageHtml !!}
        @else
            <div class="container">
                <p>Homepage content is currently unavailable.</p>
            </div>
        @endif
    </div>
@else
    {{-- The article partial owns its layout (full-bleed hero + section
         containers), so no .container wrapper here — one would box the hero.
         The page--home scope is dropped with it: this branch renders an
         HTML-mode page, not the homepage, so homepage-scoped rules must
         not apply to the article. --}}
    @include('pages.partials.article', ['page' => $page])

    @include('projects.partials.featured', ['featuredProjects' => $featuredProjects ?? collect()])
@endif
