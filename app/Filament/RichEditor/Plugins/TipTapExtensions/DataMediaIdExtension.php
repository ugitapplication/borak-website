<?php

namespace App\Filament\RichEditor\Plugins\TipTapExtensions;

use Tiptap\Core\Extension;

/**
 * PHP counterpart to `resources/js/filament/borak-media-image.js`.
 *
 * The RichEditor form state is ProseMirror JSON in Livewire, but the model
 * stores HTML. Both directions of that conversion run through the server-side
 * Tiptap editor, which only serialises attributes declared on the node — so
 * this extension must exist for `data-media-id` to survive hydration
 * (HTML → JSON) and dehydration (JSON → HTML).
 *
 * Keep this class in sync with the JavaScript extension: same name, attribute
 * name, HTML attribute mapping, and "no value means no attribute" behaviour.
 */
class DataMediaIdExtension extends Extension
{
    public static $name = 'borakMediaImage';

    /**
     * @return array<array<string, mixed>>
     */
    public function addGlobalAttributes(): array
    {
        return [
            [
                'types' => ['image'],

                'attributes' => [
                    'dataMediaId' => [
                        'default' => null,

                        'parseHTML' => static fn ($DOMNode) => $DOMNode->hasAttribute('data-media-id')
                            ? $DOMNode->getAttribute('data-media-id')
                            : null,

                        'renderHTML' => static function ($attributes): ?array {
                            $mediaId = $attributes->dataMediaId ?? null;

                            if ($mediaId === null || $mediaId === '') {
                                return null;
                            }

                            return ['data-media-id' => (string) $mediaId];
                        },
                    ],
                ],
            ],
        ];
    }
}
