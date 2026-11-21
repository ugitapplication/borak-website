@php
    // Defense in depth: the stored HTML passes through the same sanitizer the
    // legacy RichEditor path uses, at the moment of rendering.
    $safe = \App\Support\Pages\PageContentRenderer::sanitizer()->sanitize((string) $config['content']);
@endphp

<section class="site-container py-12 md:py-16" data-block-uuid="{{ $block->uuid }}">
    <div class="page__content max-w-3xl">
        {!! $safe !!}
    </div>
</section>
