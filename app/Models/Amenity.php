<?php

namespace App\Models;

use Database\Factories\AmenityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Amenity extends Model
{
    /** @use HasFactory<AmenityFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'custom_icon_media_id',
        'is_active',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    /**
     * Optional custom icon image from the Media Library. Rendered on the
     * public site instead of the curated icon when it is a public image.
     */
    public function customIconMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'custom_icon_media_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('amenities.is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('amenities.display_order')->orderBy('amenities.id');
    }

    /**
     * Amenities are never silently removed while a project still references
     * them; the deletion action and the pivot's restrict constraint both
     * enforce this. Soft-deleted projects keep their pivot rows until a hard
     * delete, so restores stay intact.
     */
    public function isDeletable(): bool
    {
        return ! $this->projects()
            ->withTrashed()
            ->exists();
    }

    /**
     * Normalise slugs so the taxonomy stays canonical even when a caller
     * bypasses the Filament form.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
