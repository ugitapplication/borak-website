<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentSnapshotFactory;
use App\Support\Revisions\PendingChanges;
use Illuminate\Validation\ValidationException;

/**
 * Publication-time integrity gate. A record is gated into the review
 * workflow only when its opt-in "requires review" flag is switched on.
 * An ungated record publishes by permission alone: past review history
 * never blocks it again. A gated record's current content must
 * correspond to a revision that was explicitly approved — anything else
 * blocks publication, including the scheduler. Approval sticks to the
 * exact approved revision; it is never inherited by later edits.
 */
final class ReviewIntegrity
{
    /**
     * Whether this record is gated into the review workflow at all:
     * only when its opt-in "requires review" flag is switched on.
     */
    public function requiresReview(Page|Project|Person $record): bool
    {
        return (bool) $record->getAttribute('requires_review');
    }

    public function hasReviewHistory(Page|Project|Person $record): bool
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->exists();
    }

    public function currentMatchesApproval(Page|Project|Person $record): bool
    {
        return $this->matchesApprovalFor(self::fingerprint($record), $record);
    }

    /**
     * Whether the fingerprint matches a still-current approval. The
     * latest decision must be an approval — a newer pending submission
     * or a changes-requested rejection supersedes any older approval of
     * the same fingerprint, so it can no longer publish. Approval
     * sticks to the revision it was given on; later edits change the
     * fingerprint and no longer correspond to it. An older approval
     * remains valid for its exact content even after an unrelated later
     * cycle was resolved.
     */
    private function matchesApprovalFor(string $fingerprint, Page|Project|Person $record): bool
    {
        $latest = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->latest('id')
            ->first();

        if ($latest === null || $latest->decision !== ReviewDecision::Approved) {
            return false;
        }

        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->where('decision', ReviewDecision::Approved->value)
            ->whereHas('revision', fn ($query) => $query->where('fingerprint', $fingerprint))
            ->exists();
    }

    /**
     * Whether the current content may be exposed publicly.
     *
     * A record only requires an exact, current approval while its
     * "requires review" flag is switched on. Review history alone
     * never gates a record.
     */
    public function publicationAllowed(Page|Project|Person $record): bool
    {
        if (! $this->requiresReview($record)) {
            return true;
        }

        return $this->currentMatchesApproval($record);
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
        $this->assertPublishableFor(self::fingerprint($record), $record, $contentKey);
    }

    /**
     * The live-row variant of assertPublishable, for flows that change
     * the live row itself (restoring a historical revision): the
     * restored live content — not any pending edits — must be approved.
     *
     * @throws ValidationException
     */
    public function assertLivePublishable(Page|Project|Person $record, string $contentKey): void
    {
        $this->assertPublishableFor(self::liveFingerprint($record), $record, $contentKey);
    }

    /**
     * @throws ValidationException
     */
    private function assertPublishableFor(string $fingerprint, Page|Project|Person $record, string $contentKey): void
    {
        if (! $this->requiresReview($record)) {
            return;
        }

        if ($this->matchesApprovalFor($fingerprint, $record)) {
            return;
        }

        throw ValidationException::withMessages([
            $contentKey => 'This record has "Requires review" switched on. Publishing or scheduling requires an approval of the current content exactly as it stands. Submit it for review instead.',
        ]);
    }

    /**
     * The fingerprint that counts for approval matching: the pending
     * edits while the record is Changed, otherwise the live content.
     */
    private static function fingerprint(Page|Project|Person $record): string
    {
        return PendingChanges::effectiveFingerprint($record);
    }

    private static function liveFingerprint(Page|Project|Person $record): string
    {
        return ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));
    }
}
