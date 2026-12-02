<?php

namespace App\Filament\Resources\GovernanceContents\Concerns;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use Illuminate\Validation\ValidationException;

trait PreparesGovernanceContentData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * Maker-checker rules (see MakerCheckerGate, decided 2026-11-22): a
     * user with the approve permission publishes directly: creating or
     * editing no longer needs a separate approval step, and the approval
     * is stamped on the record as they publish. A user without the
     * approve permission cannot publish: a brand-new page cannot be
     * created already published, and publishing a draft needs an
     * approver. Changing the content of a published page is refused
     * unless the same save returns it to draft; editing an approved
     * draft clears the approval.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeGovernanceContentData(array $data, User $actor, ?GovernanceContent $original = null): array
    {
        $page = $this->resolvePage($data['page'] ?? null, $original);
        $data['page'] = $page->value;

        $data['statement'] = filled($data['statement'] ?? null)
            ? mb_substr(trim((string) $data['statement']), 0, 20000)
            : null;
        $data['framework_text'] = filled($data['framework_text'] ?? null)
            ? mb_substr(trim((string) $data['framework_text']), 0, 20000)
            : null;

        // Topics belong to the Code of Conduct page only; the Compliance
        // page never stores them.
        $data['topics'] = $page === GovernanceContentPage::CodeOfConduct
            ? GovernanceContent::normalizeTopics($data['topics'] ?? [])
            : [];

        $data['document_id'] = $this->resolveDocumentId($data['document_id'] ?? null);

        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['updated_by'] = $actor->getKey();

        if ($original === null) {
            $data['created_by'] ??= $actor->getKey();
        }

        $this->guardPublicationTransition($actor, $data, $original);

        if ($original !== null) {
            $this->guardPublishedContentChange($data, $original);
        }

        $this->stampApprovalOnPublish($actor, $data, $original);

        return $data;
    }

    private function resolvePage(mixed $page, ?GovernanceContent $original): GovernanceContentPage
    {
        if ($original !== null) {
            // The page never changes after creation; the form disables
            // the field on edit, so an absent value keeps the original.
            if ($page === null || $page === '' || $page === $original->page->value) {
                return $original->page;
            }

            throw ValidationException::withMessages([
                'data.page' => 'The page cannot be changed after creation.',
            ]);
        }

        $resolved = GovernanceContentPage::tryFrom((string) ($page ?? ''));

        if ($resolved === null) {
            throw ValidationException::withMessages([
                'data.page' => 'Choose which governance page this content is for.',
            ]);
        }

        if (GovernanceContent::query()->where('page', $resolved->value)->exists()) {
            throw ValidationException::withMessages([
                'data.page' => "Content for {$resolved->label()} already exists. Edit that record instead.",
            ]);
        }

        return $resolved;
    }

    private function resolveDocumentId(mixed $documentId): ?int
    {
        if ($documentId === null || $documentId === '') {
            return null;
        }

        $id = (int) $documentId;

        // The download must be a document visitors can already see; a
        // draft document must never be linked from a public page.
        $published = InvestorDocument::query()->published()->whereKey($id)->exists();

        if (! $published) {
            throw ValidationException::withMessages([
                'data.document_id' => 'Choose a published document. Drafts never appear on the public site.',
            ]);
        }

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?GovernanceContent $original): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = ($data['publication_status'] ?? null) === PublicationStatus::Published->value;

        if ($wasPublished !== $willBePublished) {
            abort_unless($actor->can(Permissions::GOVERNANCE_CONTENTS_PUBLISH), 403);
        }

        if (! $willBePublished) {
            return;
        }

        // A new record has no approval yet. A user with the approve
        // permission publishes it directly; anyone else must save it as a
        // draft first, for an approver to approve and publish.
        if ($original === null) {
            if ($actor->can(Permissions::GOVERNANCE_CONTENTS_APPROVE)) {
                return;
            }

            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the page as a draft first. A user with approval permission must approve it before it can be published.',
            ]);
        }

        // An approval only covers the content it was given for: if the
        // content changed since the approval, the approval no longer
        // counts and only an approver may publish the new content.
        $contentApproved = $original->isApproved() && ! $this->contentChanged($data, $original);

        app(MakerCheckerGate::class)->assertPublishable($original, $actor, $contentApproved, 'data.publication_status');
    }

    /**
     * Whether the normalised payload changes any stored content field.
     *
     * @param  array<string, mixed>  $data
     */
    protected function contentChanged(array $data, GovernanceContent $original): bool
    {
        $contentFields = ['statement', 'framework_text', 'document_id'];

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                return true;
            }
        }

        return GovernanceContent::normalizeTopics($data['topics'] ?? [])
            !== GovernanceContent::normalizeTopics($original->topics);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, GovernanceContent $original): void
    {
        if (! $this->contentChanged($data, $original)) {
            return;
        }

        // A published page may be edited in the same save that returns
        // it to draft. Editing while it stays published is refused.
        $staysExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if (($original->isPublished() || $original->isScheduled()) && $staysExposed) {
            throw ValidationException::withMessages([
                'data.statement' => 'This page is published. Return it to draft before editing its content.',
            ]);
        }

        if ($original->isApproved()) {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
    }

    /**
     * When the save publishes the page and the actor holds the approve
     * permission, the publish IS the approval: record the actor as the
     * approver, unless an approval for the unchanged content already
     * stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?GovernanceContent $original): void
    {
        if (($data['publication_status'] ?? null) !== PublicationStatus::Published->value) {
            return;
        }

        if (! $actor->can(Permissions::GOVERNANCE_CONTENTS_APPROVE)) {
            return;
        }

        $stillApproved = $original !== null
            && $original->isApproved()
            && ! $this->contentChanged($data, $original);

        if ($stillApproved) {
            return;
        }

        $data['approved_by'] = $actor->getKey();
        $data['approved_at'] = now();
    }
}
