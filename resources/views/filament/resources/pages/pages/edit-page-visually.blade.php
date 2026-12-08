{{--
    Visual editor — Filament-embedded React app.

    Rendered inside the Filament shell by EditPageVisually. The React root
    is wire:ignored so Livewire never touches the editor DOM. The config
    script runs before the Vite module script (module scripts are deferred),
    so window.VISUAL_EDITOR is set before the app mounts.

    Livewire only allows one root element per component, so the config
    script and the Vite tags live INSIDE the single root div — anything
    left at the top level (a script, or the link tags Vite emits) throws
    MultipleRootElementsDetectedException and the page 500s.
--}}
<div wire:ignore>
    <div id="visual-editor-root"></div>

    <script>
        window.VISUAL_EDITOR = {
            page: @json($record),
            routes: {
                document: '{{ route('api.visual-editor.document', $record) }}',
                manifest: '{{ route('api.visual-editor.manifest') }}',
                save: '{{ route('api.visual-editor.save', $record) }}',
                'preview-snapshot': '{{ route('api.visual-editor.preview-snapshot', $record) }}',
                submit: '{{ route('api.visual-editor.submit', $record) }}',
                approve: '{{ route('api.visual-editor.approve', $record) }}',
                'request-changes': '{{ route('api.visual-editor.request-changes', $record) }}',
                publish: '{{ route('api.visual-editor.publish', $record) }}',
                'review-status': '{{ route('api.visual-editor.review-status', $record) }}',
                media: '{{ route('api.visual-editor.media') }}',
                'preview-embed': '{{ route('admin.pages.preview', $record).'?embed=1' }}',
                revisions: '{{ route('api.visual-editor.revisions', $record) }}',
                restore: '{{ route('api.visual-editor.restore', $record) }}',
                'preview-link': '{{ route('api.visual-editor.preview-link', $record) }}',
                entities: '{{ route('api.visual-editor.entities') }}',
            },
        };
    </script>

    @vite('resources/js/visual-editor/index.tsx')
</div>
