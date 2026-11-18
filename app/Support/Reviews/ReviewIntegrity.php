<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Project;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentSnapshotFactory;
use Illuminate\Validation\ValidationException;

/**
 * Publication-time integrity gate.
 *
 * Records that have never entered the review workflow keep the legacy
 * behavior: publishing/scheduling follows the existing permission rules.
 * Once a record enters review, its current content must correspond to a
 * revision that was explicitly approved — anything else blocks publication,
 * including the scheduler. Approval sticks to the exact approved revision;
 * it is never inherited by later edits.
 */
final class ReviewIntegrity
{
    public function hasReviewHistory(Page|Project $record): bool
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->exists();
    }

    public function currentMatchesApproval(Page|Project $record): bool
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->where('decision', ReviewDecision::Approved->value)
            ->whereHas('revision', fn ($query) => $query->where('fingerprint', self::fingerprint($record)))
            ->exists();
    }

    public function fingerprintOf(Page|Project $record): string
    {
        return self::fingerprint($record);
    }

    /**
     * @throws ValidationException
     */
    public function assertPublishable(Page|Project $record, string $contentKey): void
    {
        if (! $this->hasReviewHistory($record)) {
            return;
        }

        if ($this->currentMatchesApproval($record)) {
            return;
        }

        throw ValidationException::withMessages([
            $contentKey => 'This content has entered the review workflow. Publishing or scheduling requires an approval of the current content exactly as it stands. Submit it for review instead.',
        ]);
    }

    private static function fingerprint(Page|Project $record): string
    {
        return ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));
    }
}
