<?php

namespace App\Rules;

use App\Models\Redirect;
use App\Support\Redirects\RedirectPath;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejects a redirect source that is already claimed, comparing the
 * canonicalised path rather than the raw input so "/About-Us/" and
 * "/about-us" cannot both exist.
 */
class UniqueRedirectSource implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $normalized = RedirectPath::normalize($value);

        if ($normalized === null || $normalized === '/') {
            return;
        }

        $exists = Redirect::query()
            ->where('source_path', $normalized)
            ->when(
                $this->ignoreId !== null,
                static fn ($query) => $query->whereKeyNot($this->ignoreId),
            )
            ->exists();

        if ($exists) {
            $fail('Another redirect already uses this source path.');
        }
    }
}
