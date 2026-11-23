<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Immutable editorial review decision tied to the exact revision it
 * concerns. Publication state is tracked separately via PublicationEvent.
 */
class ContentReview extends Model
{
    protected $fillable = [
        'revision_id',
        'reviewable_type',
        'reviewable_id',
        'reviewer_id',
        'decision',
        'comments',
        'self_approval',
        'approval_authority',
        'created_at',
    ];

    public const UPDATED_AT = null;

    /**
     * Authorities under which a self-approval may be permitted.
     */
    public const AUTHORITY_SUPER_ADMIN = 'super_admin';

    public const AUTHORITY_CREATE_APPROVE = 'create_approve';

    protected function casts(): array
    {
        return [
            'decision' => ReviewDecision::class,
            'self_approval' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * How many records of a reviewable type are currently awaiting a
     * review decision: their latest review decision is Submitted.
     *
     * This is the count form of ReviewService::pendingSubmissionFor().
     * Soft-deleted reviewables are excluded by their own model's scopes.
     */
    public static function awaitingReviewCountFor(string $reviewableClass): int
    {
        $morph = (new $reviewableClass)->getMorphClass();

        return $reviewableClass::query()
            ->whereIn((new $reviewableClass)->getKeyName(), function (QueryBuilder $query) use ($morph): void {
                $query->select('reviewable_id')
                    ->from('content_reviews')
                    ->where('reviewable_type', $morph)
                    ->where('decision', ReviewDecision::Submitted)
                    ->whereIn('id', function (QueryBuilder $inner) use ($morph): void {
                        $inner->selectRaw('max(id)')
                            ->from('content_reviews')
                            ->where('reviewable_type', $morph)
                            ->groupBy('reviewable_id');
                    });
            })
            ->count();
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'revision_id');
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
