/**
 * BORAK RichEditor media identifier extension.
 *
 * Registers `data-media-id` as a global attribute of Tiptap `image` nodes, so a
 * stable Media record ID can be carried alongside the image URL inside stored
 * page HTML:
 *
 *     <img src="…" alt="…" data-media-id="123">
 *
 * This file is loaded as an ES module through
 * `RichContentPlugin::getTipTapJsExtensions()`. It must therefore use the
 * Tiptap core instance Filament exposes on `window.FilamentRichEditor` rather
 * than importing `@tiptap/core` directly (no bundler is involved).
 *
 * The PHP counterpart lives in
 * `App\Filament\RichEditor\Plugins\TipTapExtensions\DataMediaIdExtension` and
 * must be kept in sync with this file: same extension name, attribute name,
 * HTML attribute mapping, and "no value means no attribute" behaviour.
 *
 * Images without a media ID are untouched: rendering returns no attribute at
 * all, so existing content keeps its current markup.
 *
 * The Tiptap core instance must be resolved when this factory is called, not
 * when the module is evaluated: Filament loads registered assets before its
 * rich-editor bundle defines `window.FilamentRichEditor`.
 */
export default function borakMediaImageExtension() {
    const tiptap = window.FilamentRichEditor?.tiptap?.core

    if (!tiptap?.Extension) {
        console.error(
            '[borak] Cannot register the media image extension: window.FilamentRichEditor.tiptap.core is unavailable.',
        )

        return null
    }

    return tiptap.Extension.create({
        name: 'borakMediaImage',

        addGlobalAttributes() {
            return [
                {
                    types: ['image'],

                    attributes: {
                        dataMediaId: {
                            default: null,

                            parseHTML: (element) =>
                                element.hasAttribute('data-media-id')
                                    ? element.getAttribute('data-media-id')
                                    : null,

                            renderHTML: (attributes) => {
                                const mediaId = attributes.dataMediaId

                                if (
                                    mediaId === null ||
                                    mediaId === undefined ||
                                    mediaId === ''
                                ) {
                                    return {}
                                }

                                return { 'data-media-id': String(mediaId) }
                            },
                        },
                    },
                },
            ]
        },
    })
}
