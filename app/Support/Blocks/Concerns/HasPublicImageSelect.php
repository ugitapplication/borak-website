<?php

namespace App\Support\Blocks\Concerns;

use App\Filament\Blocks\Components\MediaPickerField;

/**
 * Shared editor field for picking a single public image from the Media
 * Library. The picker shows the chosen image as a thumbnail and opens a
 * modal with three ways to pick one: the Media Library, a new upload, or
 * an image URL. It stores the media ID. Only public images are eligible.
 */
trait HasPublicImageSelect
{
    protected function mediaPicker(string $field, string $label = 'Image'): MediaPickerField
    {
        return MediaPickerField::make($field)
            ->label($label);
    }
}
