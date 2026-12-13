<?php

namespace App\Support\Reviews;

use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Validation\ValidationException;

/**
 * Maker-checker for the Phase 1 corporate records (investor documents,
 * committees and governance pages).
 *
 * Rule (decided by HASAN 2026-11-22, replacing the stricter Phase 1
 * rule): the approval permission is what matters, not authorship. A user
 * who holds the approve permission may approve any record — including
 * one they created or edited — and may publish it directly; the approval
 * is recorded on the record itself (approved_by / approved_at), so the
 * audit trail stays visible in the admin infolist. A user WITHOUT the
 * approve permission (for example an Editor) can neither approve nor
 * publish: their work still needs an approver. This matches
 * ReviewService, which already lets super admins approve their own
 * pages and projects.
 *
 * Why a dedicated gate instead of extending ReviewService: that service —
 * with ReviewIntegrity, ContentSnapshotFactory and the revision recorder —
 * is typed to exactly four record types (Page, Project, Person,
 * CompanyProfile) across seven classes. Extending it blind for two more
 * types would risk the existing, already-tested review workflow. These
 * two record types therefore get the same rule, enforced in one place.
 */
final class MakerCheckerGate
{
    public function canApprove(User $actor, InvestorDocument|Committee $record): bool
    {
        return $actor->can($this->approvePermission($record)) && ! $record->isApproved();
    }

    /**
     * @throws ReviewWorkflowException
     */
    public function approve(InvestorDocument|Committee $record, User $actor): void
    {
        if (! $actor->can($this->approvePermission($record))) {
            throw new ReviewWorkflowException('You do not have permission to approve this item.');
        }

        if ($record->isApproved()) {
            throw new ReviewWorkflowException('This item has already been approved.');
        }

        $record->forceFill([
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
            'updated_by' => $actor->getKey(),
        ])->save();
    }

    public function isApproved(InvestorDocument|Committee|GovernanceContent|PopupNotice $record): bool
    {
        return $record->isApproved();
    }

    /**
     * Publication requires a valid approval for the CURRENT content, or
     * an actor who holds the approve permission: their publish IS the
     * approval, and the caller records it on the record.
     *
     * @param  bool  $contentApproved  whether an existing approval still
     *                                 covers the content about to be published (false when the content
     *                                 was changed after the approval was given)
     *
     * @throws ValidationException
     */
    public function assertPublishable(InvestorDocument|Committee|GovernanceContent|PopupNotice $record, User $actor, bool $contentApproved = true, string $field = 'data.publication_status'): void
    {
        $approved = $contentApproved && $record->isApproved();

        if ($approved || $actor->can($this->approvePermission($record))) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'This item needs approval by a user with approval permission before it can be published.',
        ]);
    }

    private function approvePermission(InvestorDocument|Committee|GovernanceContent|PopupNotice $record): string
    {
        return match (true) {
            $record instanceof InvestorDocument => Permissions::INVESTOR_DOCUMENTS_APPROVE,
            $record instanceof Committee => Permissions::COMMITTEES_APPROVE,
            $record instanceof GovernanceContent => Permissions::GOVERNANCE_CONTENTS_APPROVE,
            $record instanceof PopupNotice => Permissions::POPUP_NOTICES_APPROVE,
        };
    }
}
