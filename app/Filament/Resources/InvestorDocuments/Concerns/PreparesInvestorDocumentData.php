<?php

namespace App\Filament\Resources\InvestorDocuments\Concerns;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use Illuminate\Validation\ValidationException;

trait PreparesInvestorDocumentData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * Maker-checker rules (see MakerCheckerGate, decided 2026-11-22):
     * - A user with the approve permission publishes directly: creating
     *   or editing no longer needs a separate approval step, and the
     *   approval is stamped on the record as they publish.
     * - A user without the approve permission cannot publish: a brand-new
     *   document cannot be created already published, and publishing a
     *   draft needs an approver.
     * - Changing the content of a published document is refused: return it
     *   to draft first. Editing an approved draft clears the approval, so
     *   the changed content needs a fresh approval before publication.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeInvestorDocumentData(array $data, User $actor, ?InvestorDocument $original = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw ValidationException::withMessages([
                'data.title' => 'A document needs a title.',
            ]);
        }

        $category = InvestorDocumentCategory::fromInput($data['category'] ?? null);

        if ($category === null) {
            throw ValidationException::withMessages([
                'data.category' => 'Choose a document category.',
            ]);
        }

        $data['title'] = mb_substr($title, 0, 200);
        $data['category'] = $category->value;
        $data['year'] = $this->normalizeYear($data['year'] ?? null);
        $data['period_label'] = filled($data['period_label'] ?? null)
            ? mb_substr(trim((string) $data['period_label']), 0, 100)
            : null;
        $data['summary'] = filled($data['summary'] ?? null)
            ? mb_substr(trim((string) $data['summary']), 0, 2000)
            : null;
        $data['is_gated'] = (bool) ($data['is_gated'] ?? false);
        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['updated_by'] = $actor->getKey();

        $this->assertDocumentFile($data['media_id'] ?? null);
        $this->guardPublicationTransition($actor, $data, $original);

        if ($original !== null) {
            $this->guardPublishedContentChange($data, $original);
        }

        $this->stampApprovalOnPublish($actor, $data, $original);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?InvestorDocument $original): void
    {
        $wasPublished = $original?->isPublished() ?? false;
        $willBePublished = ($data['publication_status'] ?? null) === PublicationStatus::Published->value;

        if ($wasPublished !== $willBePublished) {
            abort_unless($actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH), 403);
        }

        if (! $willBePublished) {
            return;
        }

        // A new record has no approval yet. A user with the approve
        // permission publishes it directly; anyone else must save it as a
        // draft first, for an approver to approve and publish.
        if ($original === null) {
            if ($actor->can(Permissions::INVESTOR_DOCUMENTS_APPROVE)) {
                return;
            }

            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the document as a draft first. A user with approval permission must approve it before it can be published.',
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
    protected function contentChanged(array $data, InvestorDocument $original): bool
    {
        $contentFields = ['title', 'category', 'year', 'period_label', 'summary', 'media_id', 'is_gated'];

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Published content cannot be edited in place: return the document to
     * draft first. Editing an approved draft clears the approval, because
     * the approval was for the previous content; stampApprovalOnPublish
     * re-stamps it when the publisher holds the approve permission.
     *
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, InvestorDocument $original): void
    {
        if (! $this->contentChanged($data, $original)) {
            return;
        }

        // A published document may be edited in the same save that returns
        // it to draft. Editing while it stays published is refused.
        $staysExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if (($original->isPublished() || $original->isScheduled()) && $staysExposed) {
            throw ValidationException::withMessages([
                'data.title' => 'This document is published. Return it to draft before editing its content.',
            ]);
        }

        if ($original->isApproved()) {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
    }

    /**
     * When the save publishes the document and the actor holds the approve
     * permission, the publish IS the approval: record the actor as the
     * approver, unless an approval for the unchanged content already
     * stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?InvestorDocument $original): void
    {
        if (($data['publication_status'] ?? null) !== PublicationStatus::Published->value) {
            return;
        }

        if (! $actor->can(Permissions::INVESTOR_DOCUMENTS_APPROVE)) {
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

    private function normalizeYear(mixed $year): ?int
    {
        if (blank($year)) {
            return null;
        }

        $value = (int) $year;

        if ($value < 1990 || $value > 2100) {
            throw ValidationException::withMessages([
                'data.year' => 'Enter a year between 1990 and 2100, or leave it blank.',
            ]);
        }

        return $value;
    }

    private function assertDocumentFile(mixed $mediaId): void
    {
        if (blank($mediaId)) {
            return;
        }

        $exists = Media::query()
            ->whereKey((int) $mediaId)
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.media_id' => 'Choose a document from the Media Library.',
            ]);
        }
    }
}
