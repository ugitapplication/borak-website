<?php

namespace App\Models;

use App\Enums\CareerContentType;
use Database\Factories\CareerContentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One admin-editable Careers copy item: a Principle (dark
 * accordion), a Benefits row (the payslip), or an FAQ answer.
 *
 * The table ships empty — HR writes the copy. A public section stays
 * hidden until at least one active row of its type exists, so no
 * invented text ever renders.
 */
class CareerContent extends Model
{
    /** @use HasFactory<CareerContentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'body',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CareerContentType::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeOfType(Builder $query, CareerContentType $type): Builder
    {
        return $query->where('type', $type->value);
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
     * Rows the public page may show for a section: active, in the
     * order HR set.
     */
    public function scopeVisible(Builder $query, CareerContentType $type): Builder
    {
        return $query->ofType($type)->active()->ordered();
    }
}
