<?php

namespace App\Models;

use App\Enums\PublicationEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Audit trail for the publication lifecycle.
 *
 * Mirrors the established ProjectProgressHistory pattern: one row per
 * meaningful transition, an optional actor (null for the scheduler) and the
 * timestamp that was scheduled at the time of the event.
 */
class PublicationEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'eventable_type',
        'eventable_id',
        'event',
        'scheduled_for',
        'changed_by',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => PublicationEventType::class,
            'scheduled_for' => 'datetime',
        ];
    }

    public function eventable(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
