<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <title>Visual Editor — {{ $page->title }}</title>
        @vite('resources/js/visual-editor/index.tsx')
    </head>
    <body>
        <div id="visual-editor-root"></div>
        <script>
            window.VISUAL_EDITOR = {
                page: @json($page),
                routes: {
                    document: '{{ route('api.visual-editor.document', $page) }}',
                    manifest: '{{ route('api.visual-editor.manifest') }}',
                    save: '{{ route('api.visual-editor.save', $page) }}',
                    'preview-snapshot': '{{ route('api.visual-editor.preview-snapshot', $page) }}',
                    submit: '{{ route('api.visual-editor.submit', $page) }}',
                    approve: '{{ route('api.visual-editor.approve', $page) }}',
                    'request-changes': '{{ route('api.visual-editor.request-changes', $page) }}',
                    publish: '{{ route('api.visual-editor.publish', $page) }}',
                    'review-status': '{{ route('api.visual-editor.review-status', $page) }}',
                    media: '{{ route('api.visual-editor.media') }}',
                    'preview-embed': '{{ route('admin.pages.preview', $page).'?embed=1' }}',
                    {{-- Phase 3 routes. Guarded with Route::has() so the
                         editor still renders before these routes land; the
                         React side treats an empty string as absent. --}}
                    revisions: '{{ Route::has('api.visual-editor.revisions') ? route('api.visual-editor.revisions', $page) : '' }}',
                    restore: '{{ Route::has('api.visual-editor.restore') ? route('api.visual-editor.restore', $page) : '' }}',
                    'preview-link': '{{ Route::has('api.visual-editor.preview-link') ? route('api.visual-editor.preview-link', $page) : '' }}',
                    entities: '{{ Route::has('api.visual-editor.entities') ? route('api.visual-editor.entities') : '' }}',
                },
            };
        </script>
    </body>
</html>
