<?php

namespace App\Support\Blocks\Concerns;

use App\Filament\Blocks\Components\MediaPickerField;

/**
 * Shared editor field for picking a single public image from the Media
 * Library. The picker shows the chosen image as a thumbnail and opens a
 * modal with the library grid (search, format chips, drag-and-drop
 * upload right there) or an image URL. Clicking a thumbnail selects it;
 * "Use this image" applies the selection. It stores the media ID. Only
 * public images are eligible.
 */
trait HasPublicImageSelect
{
    protected function mediaPicker(string $field, string $label = 'Image'): MediaPickerField
    {
        return MediaPickerField::make($field)
            ->label($label);
    }
}
