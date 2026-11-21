<?php

namespace App\Support\Reviews;

use App\Enums\ReviewDecision;
use App\Models\CompanyProfile;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Revisions\ContentRevisionRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Editorial review decisions.
 *
 * Decisions are immutable events tied to the exact revision they concern.
 * Approval is bound to that revision id; content changed afterwards no
 * longer corresponds to the approval. Maker-checker is enforced here (not
 * just hidden buttons): the author of the submitted revision cannot approve
 * or request changes on it. Publication is a separate, authorized action
 * and is never triggered by this service.
 */
final class ReviewService
{
    public function __construct(
        private readonly ContentRevisionRecorder $revisions,
        private readonly ReviewIntegrity $integrity,
    ) {}

    /**
     * @return array{revision: ContentRevision, review: ContentReview}
     *
     * @throws ReviewWorkflowException
     */
    public function submit(
        Page|Project|Person|CompanyProfile $record,
        User $actor,
        ?string $summary = null,
        ?ContentRevision $revision = null,
    ): array {
        abort_unless($actor->can('submitReview', $record), 403);

        return DB::transaction(function () use ($record, $actor, $summary, $revision): array {
            if ($revision === null) {
                $revision = $this->revisions->record(
                    $record,
                    $actor,
                    $summary ?? 'Submitted for review',
                    ContentRevision::ORIGIN_REVIEW_SUBMISSION,
                );

                if ($revision === null) {
                    $revision = ContentRevision::query()
                        ->where('revisionable_type', $record->getMorphClass())
                        ->where('revisionable_id', $record->getKey())
                        ->orderByDesc('revision_number')
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($this->pendingSubmissionFor($record)?->revision_id === $revision->getKey()) {
                        throw new ReviewWorkflowException('This content is already awaiting review. Wait for a decision or make changes and resubmit.');
                    }
                }
            } elseif ($this->pendingSubmissionFor($record)?->revision_id === $revision->getKey()) {
                throw new ReviewWorkflowException('This content is already awaiting review. Wait for a decision or make changes and resubmit.');
            }

            $review = ContentReview::query()->create([
                'revision_id' => $revision->getKey(),
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::Submitted,
                'comments' => self::cleanText($summary),
                'created_at' => now(),
            ]);

            return ['revision' => $revision, 'review' => $review];
        });
    }

    public function approve(Page|Project|Person|CompanyProfile $record, User $actor, ?string $comments = null): ContentReview
    {
        abort_unless($actor->can('approveReview', $record), 403);

        return DB::transaction(function () use ($record, $actor, $comments): ContentReview {
            $submission = $this->pendingSubmissionFor($record);

            if ($submission === null) {
                throw new ReviewWorkflowException('There is no pending review submission to approve.');
            }

            $revision = $submission->revision;

            if ($revision->author_id === $actor->getKey()) {
                throw new ReviewWorkflowException('You cannot approve an item you submitted for review.');
            }

            // For the company profile the act of submission itself is part
            // of maker-checker, so a resubmission by another editor cannot be
            // approved by that same editor.
            if ($record instanceof CompanyProfile && $submission->reviewer_id === $actor->getKey()) {
                throw new ReviewWorkflowException('You cannot approve a company profile review submission you made yourself.');
            }

            return ContentReview::query()->create([
                'revision_id' => $revision->getKey(),
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::Approved,
                'comments' => self::cleanText($comments),
                'created_at' => now(),
            ]);
        });
    }

    public function requestChanges(Page|Project|Person|CompanyProfile $record, User $actor, string $comments): ContentReview
    {
        abort_unless($actor->can('requestChanges', $record), 403);

        $comments = self::cleanText($comments);

        if ($comments === null) {
            throw new ReviewWorkflowException('Provide feedback describing what needs to change.');
        }

        return DB::transaction(function () use ($record, $actor, $comments): ContentReview {
            $submission = $this->pendingSubmissionFor($record);

            if ($submission === null) {
                throw new ReviewWorkflowException('There is no pending review submission to request changes on.');
            }

            $revision = $submission->revision;

            if ($revision->author_id === $actor->getKey()) {
                throw new ReviewWorkflowException('You cannot review an item you submitted for review.');
            }

            if ($record instanceof CompanyProfile && $submission->reviewer_id === $actor->getKey()) {
                throw new ReviewWorkflowException('You cannot request changes on a company profile review submission you made yourself.');
            }

            return ContentReview::query()->create([
                'revision_id' => $revision->getKey(),
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::ChangesRequested,
                'comments' => $comments,
                'created_at' => now(),
            ]);
        });
    }

    private function pendingSubmissionFor(Page|Project|Person|CompanyProfile $record): ?ContentReview
    {
        $latest = ContentReview::query()
            ->where('reviewable_type', $record->getMorphClass())
            ->where('reviewable_id', $record->getKey())
            ->latest('id')
            ->with('revision')
            ->first();

        return $latest?->decision === ReviewDecision::Submitted ? $latest : null;
    }

    private static function cleanText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = trim($text);

        return $text === '' ? null : $text;
    }
}
