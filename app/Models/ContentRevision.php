<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable snapshot of a Page, Project or Person at a point in time.
 *
 * Rows are append-only: the application never updates or deletes them.
 * `fingerprint` is a SHA-256 of the canonical snapshot and is used to
 * detect unchanged content and to match live content against approvals.
 */
class ContentRevision extends Model
{
    public const ORIGIN_CREATE = 'create';

    public const ORIGIN_SAVE = 'save';

    public const ORIGIN_RESTORE = 'restore';

    public const ORIGIN_REVIEW_SUBMISSION = 'review_submission';

    protected $fillable = [
        'revisionable_type',
        'revisionable_id',
        'revision_number',
        'snapshot',
        'fingerprint',
        'author_id',
        'summary',
        'origin',
        'created_at',
    ];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'revision_number' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasMany<ContentReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ContentReview::class, 'revision_id')->orderBy('id');
    }

    public function latestDecision(): ?ReviewDecision
    {
        $review = $this->reviews()->latest('id')->first();

        return $review?->decision;
    }
}
