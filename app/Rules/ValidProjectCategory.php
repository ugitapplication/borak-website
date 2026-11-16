<?php

namespace App\Rules;

use App\Models\Project;
use App\Models\ProjectCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidProjectCategory implements ValidationRule
{
    public function __construct(
        private readonly ?Project $record = null,
    ) {}

    /**
     * Only active categories may be selected for a project. A project that
     * already sits under an inactive category keeps it: deactivation hides
     * the category from controls, it never repoints or hides existing
     * projects.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $category = ProjectCategory::query()->find($value);

        if (! $category instanceof ProjectCategory) {
            $fail('The selected category no longer exists. Choose an active category.');

            return;
        }

        $keepsCurrentCategory = $this->record?->exists === true
            && (int) $this->record->category_id === (int) $category->getKey();

        if (! $category->is_active && ! $keepsCurrentCategory) {
            $fail('Inactive categories cannot be selected. Activate the category first, or choose an active one.');
        }
    }
}
