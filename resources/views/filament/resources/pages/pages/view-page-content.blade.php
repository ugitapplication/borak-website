{{--
    View ("Page details") Content section: the page rendered exactly as
    visitors see it, isolated inside an iframe. The iframe points at the
    same draft-aware embed route the Preview tab uses (saved version, no
    nonce — a View page has no unsaved state). Raw homepage HTML must
    never be injected here again: public-page elements were never meant
    to live inside an admin card and can paint over the admin chrome.
--}}
@if ($previewUrl)
    <iframe
        src="{{ $previewUrl }}"
        title="Page content preview"
        loading="lazy"
        class="h-[75vh] w-full rounded-lg border border-gray-200 bg-white"
    ></iframe>
@else
    <p class="text-sm text-gray-500">No content yet</p>
@endif
