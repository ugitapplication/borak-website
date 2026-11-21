<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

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
