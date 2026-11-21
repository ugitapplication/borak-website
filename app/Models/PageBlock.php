<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'uuid',
    'page_id',
    'parent_uuid',
    'block_type',
    'sort_order',
    'schema_version',
    'config',
    'design',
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
            'design' => 'array',
            'sort_order' => 'integer',
            'schema_version' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * The parent block in the nested document tree, or null for root blocks.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(PageBlock::class, 'parent_uuid', 'uuid');
    }

    /**
     * @return HasMany<PageBlock, $this>
     *                                   Child blocks ordered by sort_order then id.
     */
    public function children(): HasMany
    {
        return $this->hasMany(PageBlock::class, 'parent_uuid', 'uuid')
            ->orderBy('sort_order')
            ->orderBy('id');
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
