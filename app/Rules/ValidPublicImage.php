<?php

namespace App\Rules;

use App\Filament\RichEditor\MediaPicker\MediaPickerAction;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A media ID is only usable as a picked image when it resolves to a
 * public image in the Media Library: missing records, private media,
 * documents and soft-deleted rows all fail. Blank values pass — the
 * field is optional and the caller adds the nullable rule.
 */
class ValidPublicImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        if (MediaPickerAction::resolvePublicImage($value) === null) {
            $fail('Choose a public image from the Media Library.');
        }
    }
}
