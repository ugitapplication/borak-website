<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\CompanyProfile;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Support\Revisions\ContentFingerprint;
use App\Support\Revisions\ContentSnapshotFactory;
use App\Support\Revisions\PendingChanges;
use Illuminate\Validation\ValidationException;

/**
 * Publication-time integrity gate.
 *
 * Pages, projects and people that have never entered the review workflow
 * keep the legacy behavior: publishing/scheduling follows the existing
 * permission rules. Once such a record enters review, its current content
 * must correspond to a revision that was explicitly approved — anything
 * else blocks publication, including the scheduler. Approval sticks to the
 * exact approved revision; it is never inherited by later edits.
 *
 * The company profile is a mandatory maker-checker record from the outset:
 * it never receives the legacy no-review-history exemption, because its
 * absence of review history must not authorize an initial publication.
 */
final class ReviewIntegrity
{
    public function hasReviewHistory(Page|Project|Person|CompanyProfile $record): bool
    {
        return ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->exists();
    }

    public function currentMatchesApproval(Page|Project|Person|CompanyProfile $record): bool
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
    private function matchesApprovalFor(string $fingerprint, Page|Project|Person|CompanyProfile $record): bool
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
     * Company profiles always require an exact, current approval; the other
     * content types only do so once they have entered the review workflow.
     */
    public function publicationAllowed(Page|Project|Person|CompanyProfile $record): bool
    {
        if ($record instanceof CompanyProfile) {
            return $this->currentMatchesApproval($record);
        }

        return ! $this->hasReviewHistory($record) || $this->currentMatchesApproval($record);
    }

    public function fingerprintOf(Page|Project|Person|CompanyProfile $record): string
    {
        return self::fingerprint($record);
    }

    /**
     * @throws ValidationException
     */
    public function assertPublishable(Page|Project|Person|CompanyProfile $record, string $contentKey): void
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
    public function assertLivePublishable(Page|Project|Person|CompanyProfile $record, string $contentKey): void
    {
        $this->assertPublishableFor(self::liveFingerprint($record), $record, $contentKey);
    }

    /**
     * @throws ValidationException
     */
    private function assertPublishableFor(string $fingerprint, Page|Project|Person|CompanyProfile $record, string $contentKey): void
    {
        $allowed = $record instanceof CompanyProfile
            ? $this->matchesApprovalFor($fingerprint, $record)
            : ! $this->hasReviewHistory($record) || $this->matchesApprovalFor($fingerprint, $record);

        if ($allowed) {
            return;
        }

        throw ValidationException::withMessages([
            $contentKey => $record instanceof CompanyProfile
                ? 'The company profile requires approval of the current content by a different reviewer before it can be published or scheduled. Submit this exact revision for review first.'
                : 'This content has entered the review workflow. Publishing or scheduling requires an approval of the current content exactly as it stands. Submit it for review instead.',
        ]);
    }

    /**
     * The fingerprint that counts for approval matching: the pending
     * edits while the record is Changed, otherwise the live content.
     */
    private static function fingerprint(Page|Project|Person|CompanyProfile $record): string
    {
        return PendingChanges::effectiveFingerprint($record);
    }

    private static function liveFingerprint(Page|Project|Person|CompanyProfile $record): string
    {
        return ContentFingerprint::of(ContentSnapshotFactory::forRecord($record));
    }
}
