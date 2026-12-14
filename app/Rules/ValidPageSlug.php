<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPageSlug implements ValidationRule
{
    /**
     * A page that already owns a reserved address keeps it: the four legal
     * pages (privacy, terms, cookies, accessibility) are CMS pages served
     * by LegalPageController, so their admin editor must keep working
     * without asking the author to move the page. Claiming a reserved
     * address from anywhere else is still rejected.
     */
    public function __construct(private readonly ?string $currentSlug = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) !== 1) {
            $fail('The slug may only contain lowercase letters, numbers, and single hyphens.');

            return;
        }

        if (Page::isReservedSlug($value) && $value !== $this->currentSlug) {
            $fail('This address is reserved for the site’s own pages (such as /projects or /admin). Choose another one.');
        }
    }
}
