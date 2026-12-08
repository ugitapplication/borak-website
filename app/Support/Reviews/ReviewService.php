<?php

namespace App\Support\Reviews;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Models\CompanyProfile;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;

/**
 * Editorial review decisions.
 *
 * Decisions are immutable events tied to the exact revision they concern.
 * Approval is bound to that revision id; content changed afterwards no
 * longer corresponds to the approval. Maker-checker is enforced here (not
 * just hidden buttons): the author of the submitted revision cannot approve
 * or request changes on it unless they hold combined content-authoring and
 * approval authority (or are a Super Admin). Publication is a separate,
 * authorized action and is never triggered by this service, except that a
 * user who self-approves and holds publication authority publishes the exact
 * approved revision immediately within the same transaction.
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
                // A Changed record is submitted on its pending edits, not
                // on a fresh snapshot of the live row (which would submit
                // the old content the editor just changed).
                $pending = PendingChanges::pendingRevisionFor($record);

                if ($pending !== null && method_exists($record, 'isChanged') && $record->isChanged()) {
                    $revision = $pending;
                } else {
                    $revision = $this->revisions->record(
                        $record,
                        $actor,
                        $summary ?? 'Submitted for review',
                        ContentRevision::ORIGIN_REVIEW_SUBMISSION,
                    );
                }

                if ($revision === null) {
                    $revision = ContentRevision::query()
                        ->where('revisionable_type', $record->getMorphClass())
                        ->where('revisionable_id', $record->getKey())
                        ->orderByDesc('revision_number')
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            if ($this->pendingSubmissionFor($record)?->revision_id === $revision->getKey()) {
                throw new ReviewWorkflowException('This content is already awaiting review. Wait for a decision or make changes and resubmit.');
            }

            $review = ContentReview::query()->create([
                'revision_id' => $revision->getKey(),
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::Submitted,
                'comments' => self::cleanText($summary),
                'self_approval' => false,
                'created_at' => now(),
            ]);

            return ['revision' => $revision, 'review' => $review];
        });
    }

    /**
     * Withdraw a pending review submission: the page leaves "In review"
     * and returns to draft, as a new immutable event on the same
     * revision — the submission itself is never deleted from the log.
     * Only the person who sent it (or a Super Admin) may withdraw it.
     *
     * @throws ReviewWorkflowException
     */
    public function withdraw(Page|Project|Person|CompanyProfile $record, User $actor): ContentReview
    {
        abort_unless($actor->can('submitReview', $record), 403);

        return DB::transaction(function () use ($record, $actor): ContentReview {
            $submission = $this->pendingSubmissionFor($record);

            if ($submission === null) {
                throw new ReviewWorkflowException('There is no pending review submission to withdraw.');
            }

            if ($submission->reviewer_id !== $actor->getKey() && ! $actor->hasRole(Roles::SUPER_ADMIN)) {
                throw new ReviewWorkflowException('Only the person who submitted this for review can withdraw it.');
            }

            return ContentReview::query()->create([
                'revision_id' => $submission->revision_id,
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::Withdrawn,
                'comments' => 'Withdrawn from review.',
                'self_approval' => false,
                'created_at' => now(),
            ]);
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

            $isSelfApproval = $revision->author_id === $actor->getKey();

            if ($isSelfApproval && ! $this->maySelfApprove($actor, $record)) {
                throw new ReviewWorkflowException('You cannot approve an item you submitted for review.');
            }

            // For the company profile the act of submission itself is part
            // of maker-checker, so a resubmission by another editor cannot be
            // approved by that same editor.
            if ($record instanceof CompanyProfile && $submission->reviewer_id === $actor->getKey()) {
                throw new ReviewWorkflowException('You cannot approve a company profile review submission you made yourself.');
            }

            $authority = $isSelfApproval ? $this->selfApprovalAuthority($actor) : null;

            $review = ContentReview::query()->create([
                'revision_id' => $revision->getKey(),
                'reviewable_type' => $record->getMorphClass(),
                'reviewable_id' => $record->getKey(),
                'reviewer_id' => $actor->getKey(),
                'decision' => ReviewDecision::Approved,
                'comments' => self::cleanText($comments),
                'self_approval' => $isSelfApproval,
                'approval_authority' => $authority,
                'created_at' => now(),
            ]);

            // A user who self-approves and holds publication authority
            // publishes the exact approved revision immediately, within the
            // same transaction. Ordinary cross-user approvals are never
            // auto-published here; publication remains a separate action.
            if ($isSelfApproval && $record instanceof Page && $actor->can(Permissions::PAGES_PUBLISH)) {
                $this->publishPage($record, $actor);
            }

            return $review;
        });
    }

    /**
     * Record the approval a direct publish stamps: publishing by an
     * approver IS the approval of the exact content going live, so the
     * event log must say so. Without this, the Saved-state panel — which
     * reads only the event log, never the record's approval columns —
     * keeps reporting the older approval as outdated right after a
     * direct publish, even though the publisher just approved this
     * content. The event is bound to the revision being published: the
     * pending revision while the record is Changed, otherwise the live
     * revision. Returns null when a current approval already covers
     * this content (no duplicate event) or when no revision exists.
     */
    public function recordDirectPublishApproval(Page|Project|Person $record, User $actor): ?ContentReview
    {
        // A current approval already covers this exact content — the
        // panel already shows it as approved, so record nothing.
        if ($this->integrity->currentMatchesApproval($record)) {
            return null;
        }

        // The content being approved: the pending edits while Changed,
        // otherwise the live content.
        $pending = PendingChanges::pendingRevisionFor($record);

        if ($pending !== null && method_exists($record, 'isChanged') && $record->isChanged()) {
            $revision = $pending;
        } else {
            $revision = $this->revisions->record(
                $record,
                $actor,
                null,
                ContentRevision::ORIGIN_SAVE,
            ) ?? ContentRevision::query()
                ->where('revisionable_type', $record->getMorphClass())
                ->where('revisionable_id', $record->getKey())
                ->orderByDesc('revision_number')
                ->first();
        }

        if ($revision === null) {
            return null;
        }

        $isSelfApproval = $revision->author_id === $actor->getKey();

        return ContentReview::query()->create([
            'revision_id' => $revision->getKey(),
            'reviewable_type' => $record->getMorphClass(),
            'reviewable_id' => $record->getKey(),
            'reviewer_id' => $actor->getKey(),
            'decision' => ReviewDecision::Approved,
            'comments' => 'Approved by direct publish.',
            'self_approval' => $isSelfApproval,
            'approval_authority' => $isSelfApproval ? $this->selfApprovalAuthority($actor) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Centralized, explicit self-approval authorization decision.
     *
     * An ordinary user cannot self-approve. Self-approval is permitted when
     * the actor is a Super Admin, or holds combined authority: the approval
     * permission together with content creation or update authority for the
     * record's type. Existing permissions are reused; no new permission
     * system is introduced.
     */
    public function maySelfApprove(User $actor, Page|Project|Person|CompanyProfile $record): bool
    {
        // Super Admin is never blocked by the ordinary self-approval restriction.
        if ($actor->hasRole(Roles::SUPER_ADMIN)) {
            return true;
        }

        $permissions = $this->selfApprovalPermissions($record->getMorphClass());

        // Company profiles and any record type without a defined approval
        // permission keep the strict maker-checker rule: no self-approval.
        if ($permissions === null) {
            return false;
        }

        // Combined authority: the actor can both author/edit content and
        // approve revisions for this record type.
        return $actor->can($permissions['approve'])
            && ($actor->can($permissions['create']) || $actor->can($permissions['update']));
    }

    /**
     * Map a record type to the existing permissions that govern whether its
     * author may self-approve a submission.
     *
     * @return array{approve: string, create: string, update: string}|null
     */
    private function selfApprovalPermissions(string $morphClass): ?array
    {
        return match ($morphClass) {
            Page::class => [
                'approve' => Permissions::PAGES_APPROVE,
                'create' => Permissions::PAGES_CREATE,
                'update' => Permissions::PAGES_UPDATE,
            ],
            Project::class => [
                'approve' => Permissions::PROJECTS_APPROVE,
                'create' => Permissions::PROJECTS_CREATE,
                'update' => Permissions::PROJECTS_UPDATE,
            ],
            Person::class => [
                'approve' => Permissions::PEOPLE_APPROVE,
                'create' => Permissions::PEOPLE_CREATE,
                'update' => Permissions::PEOPLE_UPDATE,
            ],
            default => null,
        };
    }

    private function selfApprovalAuthority(User $actor): string
    {
        return $actor->hasRole(Roles::SUPER_ADMIN)
            ? ContentReview::AUTHORITY_SUPER_ADMIN
            : ContentReview::AUTHORITY_CREATE_APPROVE;
    }

    /**
     * Publish the exact approved revision immediately.
     *
     * Reuses the existing publication integrity gate and the existing audit
     * recorder so no separate publication system is created and every
     * publication is audited.
     */
    private function publishPage(Page $page, User $actor): void
    {
        if (! $page->isDraft() && ! $page->isScheduled()) {
            return;
        }

        app(ReviewIntegrity::class)->assertPublishable($page, 'data.content');

        $beforeStatus = $page->status->value;
        $beforePublishedAt = $page->published_at;

        $page->forceFill([
            'status' => PageStatus::Published->value,
            'published_at' => now(),
            'updated_by' => $actor->getKey(),
        ])->save();

        app(PublicationRecorder::class)->recordStatusChange(
            $page,
            $beforeStatus,
            PageStatus::Published->value,
            $beforePublishedAt,
            now(),
            $actor,
        );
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
                'self_approval' => false,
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
