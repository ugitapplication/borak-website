<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'uuid',
    'page_id',
    'block_type',
    'sort_order',
    'schema_version',
    'config',
    'label',
    'is_enabled',
    'created_by',
    'updated_by',
])]
class PageBlock extends Model
{
    protected $attributes = [
        'schema_version' => 1,
        'is_enabled' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (PageBlock $block): void {
            if (blank($block->uuid)) {
                $block->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'config' => 'array',
            'sort_order' => 'integer',
            'schema_version' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
