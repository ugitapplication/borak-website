<?php

namespace App\Models;

use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable snapshot of a Page, Project, Person, Committee,
 * InvestorDocument or GovernanceContent at a point in time.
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

    /**
     * Edits saved against a live record, held back from the public site
     * until "Publish changes" applies them. The latest pending revision
     * of a Changed record is its current draft of changes.
     */
    public const ORIGIN_PENDING = 'pending';

    protected $fillable = [
        'revisionable_type',
        'revisionable_id',
        'revision_number',
        'snapshot',
        'fingerprint',
        'author_id',
        'base_revision_id',
        'branch_id',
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
            'base_revision_id' => 'integer',
            'branch_id' => 'string',
        ];
    }

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The canonical baseline revision this draft branches from, or null.
     */
    public function baseRevision(): BelongsTo
    {
        return $this->belongsTo(ContentRevision::class, 'base_revision_id');
    }

    /**
     * All draft revisions (origin 'save') that share this branch_id.
     */
    public function branchRevisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class, 'branch_id', 'branch_id')
            ->where('origin', ContentRevision::ORIGIN_SAVE)
            ->orderBy('revision_number');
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
