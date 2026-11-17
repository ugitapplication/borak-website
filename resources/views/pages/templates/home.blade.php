{{--
    Developer-controlled homepage template.

    CMS content is rendered through the shared article partial so the
    existing PageContentRenderer sanitization and media handling stay in
    force. Future BORAK homepage sections belong in this file, not in the
    CMS body.
--}}
<div class="container container--wide page--home">
    @include('pages.partials.article', ['page' => $page])
</div>

@include('projects.partials.featured', ['featuredProjects' => $featuredProjects ?? collect()])
