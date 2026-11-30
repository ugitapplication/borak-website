<?php

namespace App\Models;

use Database\Factories\LeadershipGroupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A leadership group (Board of Directors, Executive Management, …).
 *
 * Groups are admin-managed data, not code: an editor can rename a group,
 * reorder it, deactivate it, or add a new one without a deploy. The single
 * group flagged `is_board` is the board — committee chairs and members
 * must come from it, and the public board page renders it first.
 */
class LeadershipGroup extends Model
{
    /** @use HasFactory<LeadershipGroupFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
        'is_active',
        'is_board',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_board' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Exactly one group is the board. Flagging a second group clears
        // the flag on the first, so the "board member" rule can never match
        // two different groups at once.
        static::saving(function (LeadershipGroup $group): void {
            if (! $group->is_board) {
                return;
            }

            $others = static::query()->where('is_board', true);

            if ($group->exists) {
                $others->whereKeyNot($group->getKey());
            }

            $others->update(['is_board' => false]);
        });
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'leadership_group_person')
            ->withPivot(['designation', 'display_order', 'is_primary'])
            ->withTimestamps()
            ->orderByPivot('display_order')
            ->orderBy('people.display_order')
            ->orderBy('people.id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeBoard(Builder $query): Builder
    {
        return $query->where('is_board', true);
    }

    /**
     * The board group, or null when no group is flagged (for example on a
     * fresh database before the seeder runs).
     */
    public static function board(): ?self
    {
        return static::query()->board()->first();
    }

    /**
     * A group may only be removed when nothing points at it — including
     * soft-deleted people, which still hold a membership and would break
     * a later restore.
     */
    public function isDeletable(): bool
    {
        return ! Person::query()
            ->withTrashed()
            ->whereHas('groups', fn (Builder $query): Builder => $query->whereKey($this->getKey()))
            ->exists();
    }

    /**
     * Normalise slugs so public group lookups stay canonical even when a
     * caller bypasses the Filament form.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
