{{--
    Preview tab (Phase 3, one editor): the page rendered exactly as
    visitors see it, read-only, inside the editor. The iframe shows the
    last saved version until "Preview my unsaved edits" builds a draft
    snapshot from the current form state. There are no Save, Approve or
    editing controls here — editing happens on the Edit tab.
--}}
<div class="space-y-4">
    <p class="text-sm text-gray-500">
        @if ($showingUnsaved)
            Showing your unsaved edits. They are not saved yet — save to keep them, or switch back to Edit to keep working.
        @else
            Showing the last saved version of the page, exactly as visitors see it. To see unsaved edits, use the button below — or Preview at the top of the page.
        @endif
    </p>

    <div>
        <button
            type="button"
            wire:click="refreshPagePreview"
            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
        >
            Preview my unsaved edits
        </button>
    </div>

    <iframe
        src="{{ $previewUrl }}"
        title="Page preview"
        loading="lazy"
        class="h-[75vh] w-full rounded-lg border border-gray-200 bg-white"
    ></iframe>
</div>
