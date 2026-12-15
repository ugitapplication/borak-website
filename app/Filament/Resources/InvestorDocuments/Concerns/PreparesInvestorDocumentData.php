<?php

namespace App\Filament\Resources\InvestorDocuments\Concerns;

use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Permissions;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Reviews\MakerCheckerGate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

trait PreparesInvestorDocumentData
{
    /**
     * Enforces the publication lifecycle independently of action visibility.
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

        $type = $this->normalizeDocumentType($data['type_id'] ?? null);

        if ($type === null) {
            throw ValidationException::withMessages([
                'data.type_id' => 'Choose a document type.',
            ]);
        }

        $data['title'] = mb_substr($title, 0, 200);
        $data['type_id'] = $type->getKey();
        $data['fiscal_year_start'] = $this->normalizeFiscalYearStart($data['fiscal_year_start'] ?? null);
        $data['period_type'] = $this->normalizePeriodType($data['period_type'] ?? null, $type);
        $data['summary'] = filled($data['summary'] ?? null)
            ? mb_substr(trim((string) $data['summary']), 0, 300)
            : null;
        // An emptied RichEditor still submits markup: only real text counts.
        $data['description'] = trim(strip_tags((string) ($data['description'] ?? ''))) === ''
            ? null
            : $data['description'];
        $data['is_gated'] = (bool) ($data['is_gated'] ?? false);
        $data['meeting_no'] = filled($data['meeting_no'] ?? null)
            ? mb_substr(trim((string) $data['meeting_no']), 0, 100)
            : null;
        $data['meeting_date'] = filled($data['meeting_date'] ?? null) ? $data['meeting_date'] : null;
        $data['login_process_url'] = filled($data['login_process_url'] ?? null)
            ? mb_substr(trim((string) $data['login_process_url']), 0, 2048)
            : null;

        // A governance document has no investor facts: no fiscal year,
        // quarter, document date, summary or meeting. Clearing them here
        // mirrors the menu rule that switching a link type clears the
        // other destination, so re-filing never leaves stale values.
        if ($type->scope === InvestorDocumentType::SCOPE_GOVERNANCE) {
            $data['fiscal_year_start'] = null;
            $data['period_type'] = null;
            $data['document_date'] = null;
            $data['summary'] = null;
            $data['meeting_no'] = null;
            $data['meeting_date'] = null;
            $data['login_process_url'] = null;
        }

        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['updated_by'] = $actor->getKey();
        $data = PublicationSchedule::normalizeScheduledPublication($data);

        // A PDF uploaded in the form lands in the Media Library as a
        // public document and becomes the attached file. It wins over a
        // library choice made in the same save.
        $this->storeUploadedFile($data, $actor);
        unset($data['file_upload']);

        if ($type->hub === InvestorDocumentType::HUB_AGM) {
            $this->storeNoticeUpload($data, $actor);
        }

        unset($data['notice_upload']);

        // Meeting facts belong to AGM records only: re-filing a document
        // under another type drops them, so a financial statement never
        // keeps a stale meeting number or notice. This runs after the
        // uploads, so a notice can never be attached to a non-AGM type.
        if ($type->hub !== InvestorDocumentType::HUB_AGM) {
            $data['meeting_no'] = null;
            $data['meeting_date'] = null;
            $data['notice_media_id'] = null;
            $data['login_process_url'] = null;
        }

        $this->assertDocumentFile($data['media_id'] ?? null);
        $this->assertDocumentFile($data['notice_media_id'] ?? null, 'notice_media_id');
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
        // Changed counts as live: a record whose edits are held as pending
        // changes is still live, so saving it is not a publication change.
        // Scheduled counts as exposed too: the scheduler will make it
        // public without any further review.
        $wasExposed = ($original?->isPublished() ?? false)
            || ($original?->isScheduled() ?? false);
        $willBeExposed = in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true);

        if ($wasExposed !== $willBeExposed) {
            abort_unless($actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH), 403);
        }

        // Editing a live record while it stays live never exposes
        // anything: the edits are held as pending changes, so the
        // approval gate runs when they are published, not on save. A
        // scheduled record edited while it stays scheduled is the same:
        // the approval is voided by the content change, and the
        // scheduler refuses to publish it until it is approved again.
        if ($wasExposed && $willBeExposed) {
            return;
        }

        if (! $willBeExposed) {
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
     * Every content field must be listed here: a field missing from this
     * list silently bypasses the pending-changes flow on live edits
     * (the PR #119 silent-loss class for projects).
     *
     * @param  array<string, mixed>  $data
     */
    protected function contentChanged(array $data, InvestorDocument $original): bool
    {
        $contentFields = ['title', 'type_id', 'fiscal_year_start', 'period_type', 'summary', 'description', 'media_id', 'is_gated', 'meeting_no', 'meeting_date', 'notice_media_id', 'login_process_url'];

        foreach ($contentFields as $field) {
            $new = $data[$field] ?? null;
            $old = $original->getAttribute($field);

            // The form sends the meeting date as a Y-m-d string while the
            // record holds a Carbon: compare both as dates, or every
            // save of a meeting would look like a content change.
            if ($field === 'meeting_date') {
                $new = filled($new) ? Carbon::parse($new)->format('Y-m-d') : null;
                $old = $old !== null ? $old->format('Y-m-d') : null;
            }

            if ($new != $old) {
                return true;
            }
        }

        return false;
    }

    /**
     * Editing live content no longer refuses: the save holds the edits as
     * pending changes and the live site is untouched. The approval was
     * for the previous content, so it is voided — a draft or scheduled
     * save clears it here, in the payload; a pending save clears it on
     * the record itself.
     *
     * @param  array<string, mixed>  $data
     */
    protected function guardPublishedContentChange(array &$data, InvestorDocument $original): void
    {
        if (! $this->contentChanged($data, $original)) {
            return;
        }

        if ($original->isApproved()) {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
    }

    /**
     * When the save publishes or schedules the document and the actor
     * holds the approve permission, the publish IS the approval: record
     * the actor as the approver, unless an approval for the unchanged
     * content already stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?InvestorDocument $original): void
    {
        if (! in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true)) {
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

    private function normalizeDocumentType(mixed $typeId): ?InvestorDocumentType
    {
        if (blank($typeId) || ! is_numeric($typeId)) {
            return null;
        }

        return InvestorDocumentType::query()->find((int) $typeId);
    }

    private function normalizeFiscalYearStart(mixed $year): ?int
    {
        if (blank($year)) {
            return null;
        }

        $value = (int) $year;

        if ($value < 1990 || $value > 2100) {
            throw ValidationException::withMessages([
                'data.fiscal_year_start' => 'Enter a start year between 1990 and 2100, or leave it blank.',
            ]);
        }

        return $value;
    }

    /**
     * The period is derived from the type, never typed freehand:
     * quarterly types keep their quarter, annual reports are always
     * "Annual", everything else has no period.
     */
    private function normalizePeriodType(mixed $period, InvestorDocumentType $type): ?string
    {
        if ($type->isQuarterly()) {
            if (blank($period)) {
                return null;
            }

            $value = (string) $period;

            if (! in_array($value, InvestorDocument::QUARTER_TYPES, true)) {
                throw ValidationException::withMessages([
                    'data.period_type' => 'Choose a quarter (Q1–Q4 or Half-year), or leave it blank.',
                ]);
            }

            return $value;
        }

        if ($type->hub === InvestorDocumentType::HUB_ANNUAL_REPORTS) {
            return InvestorDocument::PERIOD_ANNUAL;
        }

        return null;
    }

    /**
     * The upload replaces a library choice made in the same save. A failed
     * store never leaves a stray file behind: the storage service deletes
     * the stored files on failure.
     *
     * @param  array<string, mixed>  $data
     */
    private function storeUploadedFile(array &$data, User $actor): void
    {
        $upload = $data['file_upload'] ?? null;

        if (blank($upload)) {
            return;
        }

        if (! $upload instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'data.file_upload' => 'Upload a PDF file.',
            ]);
        }

        try {
            $media = app(MediaStorageService::class)->store($upload, [
                'visibility' => Media::VISIBILITY_PUBLIC,
            ], $actor);
        } catch (MediaValidationException $exception) {
            throw ValidationException::withMessages([
                'data.file_upload' => $exception->messages,
            ]);
        }

        $data['media_id'] = $media->getKey();
    }

    /**
     * Same rule as the main file: the upload replaces a library choice
     * made in the same save.
     *
     * @param  array<string, mixed>  $data
     */
    private function storeNoticeUpload(array &$data, User $actor): void
    {
        $upload = $data['notice_upload'] ?? null;

        if (blank($upload)) {
            return;
        }

        if (! $upload instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'data.notice_upload' => 'Upload a PDF file.',
            ]);
        }

        try {
            $media = app(MediaStorageService::class)->store($upload, [
                'visibility' => Media::VISIBILITY_PUBLIC,
            ], $actor);
        } catch (MediaValidationException $exception) {
            throw ValidationException::withMessages([
                'data.notice_upload' => $exception->messages,
            ]);
        }

        $data['notice_media_id'] = $media->getKey();
    }

    private function assertDocumentFile(mixed $mediaId, string $field = 'media_id'): void
    {
        if (blank($mediaId)) {
            return;
        }

        $exists = Media::query()
            ->whereKey((int) $mediaId)
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.'.$field => 'Choose a public document from the Media Library. Private documents cannot be attached to an investor document.',
            ]);
        }
    }
}
