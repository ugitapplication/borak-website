<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Person;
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
    public function hasReviewHistory(Page|Project|Person $record): bool
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->exists();
    }

    public function currentMatchesApproval(Page|Project|Person $record): bool
    {
        // The latest decision must be an approval; a newer pending
        // submission or a changes-requested rejection supersedes any older
        // approval of the same fingerprint, so it can no longer publish.
        $latest = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->latest('id')
            ->first();

        if ($latest === null || $latest->decision !== ReviewDecision::Approved) {
            return false;
        }

        // The exact content must have been approved. Approval sticks to the
        // revision it was given on; later edits change the fingerprint and
        // no longer correspond to it. An older approval remains valid for
        // its exact content even after an unrelated later cycle was resolved.
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->where('decision', ReviewDecision::Approved->value)
            ->whereHas('revision', fn ($query) => $query->where('fingerprint', self::fingerprint($record)))
            ->exists();
    }

    public function fingerprintOf(Page|Project|Person $record): string
    {
        return self::fingerprint($record);
    }

    /**
     * @throws ValidationException
     */
    public function assertPublishable(Page|Project|Person $record, string $contentKey): void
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

    private static function fingerprint(Page|Project|Person $record): string
    {
        return ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));
    }
}
