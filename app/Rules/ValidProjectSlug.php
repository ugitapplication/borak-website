<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidProjectSlug implements ValidationRule
{
    /**
     * Slugs must be URL-safe lowercase words separated by single hyphens.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) !== 1) {
            $fail('The slug may only contain lowercase letters, numbers, and single hyphens.');
        }
    }
}
