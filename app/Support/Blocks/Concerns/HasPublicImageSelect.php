<?php

namespace App\Support\Blocks\Concerns;

use App\Filament\Blocks\Components\MediaPickerField;

/**
 * Shared editor field for picking a single public image from the Media
 * Library. It stores the media ID. Only public images are eligible.
 */
trait HasPublicImageSelect
{
    protected function mediaPicker(string $field, string $label = 'Image'): MediaPickerField
    {
        return MediaPickerField::make($field)
            ->label($label);
    }
}
