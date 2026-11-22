<?php

namespace App\Support\Reviews;

use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Validation\ValidationException;

/**
 * Maker-checker for the Phase 1 corporate records (investor documents
 * and committees).
 *
 * Why a dedicated gate instead of extending ReviewService: that service —
 * with ReviewIntegrity, ContentSnapshotFactory and the revision recorder —
 * is typed to exactly four record types (Page, Project, Person,
 * CompanyProfile) across seven classes, and its behaviour cannot be
 * verified on this VM (PHP 8.3 cannot boot the app — see AGENTS.md).
 * Extending it blind for two more types would risk the existing,
 * already-tested review workflow. These two record types therefore get
 * the same rule, enforced in one place: the author can never approve
 * their own record, and nothing publishes without an approval by a
 * different user. The approval (approved_by / approved_at) is stored on
 * the record itself, so the audit trail is visible in the admin infolist.
 *
 * The rule is deliberately stricter than ReviewService's super-admin
 * exception: for legally sensitive investor and governance content, even
 * a super admin may not approve their own document. A future phase may
 * migrate these records into ReviewService once tests can run on PHP 8.4+.
 */
final class MakerCheckerGate
{
    public function canApprove(User $actor, InvestorDocument|Committee $record): bool
    {
        if (! $actor->can($this->approvePermission($record))) {
            return false;
        }

        // The author can never approve their own record.
        if ((int) $actor->getKey() === (int) $record->created_by) {
            return false;
        }

        return ! $record->isApproved();
    }

    /**
     * @throws ReviewWorkflowException
     */
    public function approve(InvestorDocument|Committee $record, User $actor): void
    {
        if ((int) $actor->getKey() === (int) $record->created_by) {
            throw new ReviewWorkflowException('You cannot approve an item you created. A different reviewer must approve it.');
        }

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

    public function isApproved(InvestorDocument|Committee $record): bool
    {
        return $record->isApproved();
    }

    /**
     * Publication requires an approval by a different user than the author.
     * The publisher's identity does not matter beyond holding the publish
     * permission (checked by the policy): maker and checker must be two
     * different people, whichever of them clicks Publish.
     *
     * @throws ValidationException
     */
    public function assertPublishable(InvestorDocument|Committee $record, string $field = 'data.title'): void
    {
        if ($record->isApproved()) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'This item needs approval by a different reviewer before it can be published. The author cannot approve it.',
        ]);
    }

    private function approvePermission(InvestorDocument|Committee $record): string
    {
        return $record instanceof InvestorDocument
            ? Permissions::INVESTOR_DOCUMENTS_APPROVE
            : Permissions::COMMITTEES_APPROVE;
    }
}
