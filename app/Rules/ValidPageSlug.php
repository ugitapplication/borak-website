<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPageSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) !== 1) {
            $fail('The slug may only contain lowercase letters, numbers, and single hyphens.');

            return;
        }

        if (Page::isReservedSlug($value)) {
            $fail('This slug is reserved by the system. Choose another one.');
        }
    }
}
