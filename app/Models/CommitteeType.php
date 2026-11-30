<?php

namespace App\Models;

use Database\Factories\CommitteeTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A committee type (Audit Committee, Nomination & Remuneration, …).
 *
 * Types are admin-managed data, not code: an editor can rename a type,
 * reorder it, deactivate it, or add a new one without a deploy.
 */
class CommitteeType extends Model
{
    /** @use HasFactory<CommitteeTypeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function committees(): HasMany
    {
        return $this->hasMany(Committee::class, 'committee_type_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * A type may only be removed when nothing points at it — including
     * soft-deleted committees, which still hold a foreign key and would
     * break a later restore.
     */
    public function isDeletable(): bool
    {
        return ! Committee::query()
            ->withTrashed()
            ->where('committee_type_id', $this->getKey())
            ->exists();
    }

    /**
     * Normalise slugs so public type lookups stay canonical even when a
     * caller bypasses the Filament form.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
