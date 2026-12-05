<?php

namespace App\Models;

use App\Enums\OfficeType;
use App\Support\Settings\SettingsService;
use Database\Factories\OfficeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Office extends Model
{
    /** @use HasFactory<OfficeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'site_setting_id',
        'name',
        'type',
        'address',
        'phone',
        'email',
        'business_hours',
        'latitude',
        'longitude',
        'is_primary',
        'is_active',
        'display_order',
    ];

    protected $attributes = [
        'type' => OfficeType::Registered->value,
        'is_primary' => false,
        'is_active' => true,
        'display_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_setting_id' => 'integer',
            'type' => OfficeType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Office $office): void {
            $office->name = trim((string) $office->name);
            $office->display_order = max(0, (int) $office->display_order);

            if ($office->name === '') {
                throw ValidationException::withMessages([
                    'data.name' => 'Enter an office name.',
                ]);
            }

            // Designating a primary office clears the designation on every
            // other office in the same settings group, so the invariant holds
            // no matter which office is saved. No partial unique index (not
            // portable across SQLite and MySQL) is required.
            if (! $office->is_primary) {
                return;
            }

            $query = static::query()->where('site_setting_id', $office->site_setting_id);

            if ($office->exists) {
                $query->whereKeyNot($office->getKey());
            }

            $query->update(['is_primary' => false]);
        });

        static::saved(function (): void {
            SettingsService::forget();
        });

        static::deleted(function (): void {
            SettingsService::forget();
        });
    }

    public function settings(): BelongsTo
    {
        return $this->belongsTo(SiteSetting::class, 'site_setting_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function isPrimary(): bool
    {
        return $this->is_primary;
    }
}
