<?php

namespace App\Rules;

use App\Filament\RichEditor\MediaPicker\MediaPickerAction;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A media ID is only usable as a linked menu file when it resolves to a
 * public image or PDF in the Media Library: missing records, private
 * media, other documents and soft-deleted rows all fail. Blank values
 * pass — the field is optional and the caller adds the nullable rule.
 */
class ValidPublicPreviewableFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        if (MediaPickerAction::resolvePublicFile($value) === null) {
            $fail('Choose a public PDF or image from the Media Library.');
        }
    }
}
