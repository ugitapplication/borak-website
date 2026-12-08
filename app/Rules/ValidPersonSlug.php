<?php

namespace App\Rules;

use App\Models\Person;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * A leadership record's page address, unique across live and deleted
 * records — with a different message for each, because the fix is
 * different: a live collision means "choose another address", a deleted
 * record holding the address means "restore it from the trash". The
 * plain unique rule cannot tell the two apart. Blank is allowed — the
 * address is generated from the name then, and the normalisation
 * backstop catches a trashed collision on that path too.
 */
class ValidPersonSlug implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    /**
     * @param  Closure(string, ?string=): mixed  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = Str::slug((string) ($value ?? ''));

        if ($slug === '') {
            return;
        }

        $live = Person::query()
            ->where('slug', $slug)
            ->when($this->ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($this->ignoreId))
            ->exists();

        if ($live) {
            $fail('The page address (slug) has already been taken.');

            return;
        }

        $heldByDeleted = Person::onlyTrashed()
            ->where('slug', $slug)
            ->when($this->ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($this->ignoreId))
            ->exists();

        if ($heldByDeleted) {
            $fail('A deleted leadership record already uses this address. Restore it from the Leadership list (Trashed filter) or choose a different address.');
        }
    }
}
