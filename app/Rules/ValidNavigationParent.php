<?php

namespace App\Rules;

use App\Models\NavigationItem;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidNavigationParent implements ValidationRule
{
    public function __construct(
        private readonly ?NavigationItem $record = null,
        private readonly ?string $location = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $parent = NavigationItem::query()->find($value);

        if (! $parent instanceof NavigationItem) {
            $fail('The selected parent menu item no longer exists.');

            return;
        }

        if ($this->record?->exists && $parent->is($this->record)) {
            $fail('A menu item cannot be its own parent.');

            return;
        }

        if ($this->location !== null && $parent->location !== $this->location) {
            $fail('Parent and child menu items must use the same navigation location.');

            return;
        }

        if ($this->record?->exists && $parent->isDescendantOf($this->record)) {
            $fail('This parent would create a circular menu structure.');

            return;
        }

        if ($parent->depth() >= NavigationItem::MAX_DEPTH) {
            $fail('Menus support at most two submenu levels.');
        }
    }
}
