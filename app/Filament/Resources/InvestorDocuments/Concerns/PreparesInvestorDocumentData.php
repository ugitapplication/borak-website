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
     * Maker-checker rules (see MakerCheckerGate):
     * - A brand-new document cannot be created already published: save it
     *   as a draft first, get approval from a different reviewer, then
     *   publish it.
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

        // A new record has no approval yet: it must be saved as a draft
        // first, approved by a different reviewer, and then published.
        if ($original === null) {
            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the document as a draft first. A different reviewer must approve it before it can be published.',
            ]);
        }

        app(MakerCheckerGate::class)->assertPublishable($original);
    }

    /**
     * Published content cannot be edited in place: return the document to
     * draft first. Editing an approved draft clears the approval, because
     * the approval was for the previous content.
     *
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, InvestorDocument $original): void
    {
        $contentFields = ['title', 'category', 'year', 'period_label', 'summary', 'media_id', 'is_gated'];

        $changed = false;

        foreach ($contentFields as $field) {
            if (($data[$field] ?? null) != $original->getAttribute($field)) {
                $changed = true;
                break;
            }
        }

        if (! $changed) {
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
