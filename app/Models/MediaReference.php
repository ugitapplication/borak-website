<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaReference extends Model
{
    protected $fillable = [
        'media_id',
        'referenceable_type',
        'referenceable_id',
        'reference_field',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_id' => 'integer',
            'referenceable_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function referenceable(): MorphTo
    {
        return $this->morphTo();
    }
}
