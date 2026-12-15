<?php

namespace App\Filament\Resources\PopupNotices\Concerns;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Permissions;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Reviews\MakerCheckerGate;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

trait PreparesPopupNoticeData
{
    /**
     * Normalise the form payload into persisted columns and enforce the
     * publication lifecycle independently of action visibility.
     *
     * Maker-checker rules (see MakerCheckerGate, decided 2026-11-22): a
     * user with the approve permission publishes directly: creating or
     * editing no longer needs a separate approval step, and the approval
     * is stamped on the record as they publish. A user without the
     * approve permission cannot publish: a brand-new notice cannot be
     * created already published, and publishing a draft needs an
     * approver. Changing the content of a published notice is refused
     * unless the same save returns it to draft; editing an approved
     * draft clears the approval.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePopupNoticeData(array $data, User $actor, ?PopupNotice $original = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));

        $data['title'] = $title === '' ? null : mb_substr($title, 0, 200);

        $label = trim((string) ($data['label'] ?? ''));

        $data['label'] = $label === '' ? null : mb_substr($label, 0, 100);

        $type = PopupNoticeContentType::tryFrom((string) ($data['content_type'] ?? ''));

        if ($type === null) {
            throw ValidationException::withMessages([
                'data.content_type' => 'Choose what kind of content this notice shows.',
            ]);
        }

        $data['content_type'] = $type->value;

        // A notice holds exactly one kind of content: the other kinds
        // are cleared, so switching types never leaves stale content
        // behind to surface later. A body of only empty paragraphs
        // (what the editor sends for blank text) counts as no text.
        $body = $type === PopupNoticeContentType::Text ? trim((string) ($data['body'] ?? '')) : '';

        $data['body'] = $body !== '' && trim(strip_tags($body)) !== ''
            ? mb_substr($body, 0, 20000)
            : null;
        $data['image_media_id'] = $type === PopupNoticeContentType::Image
            ? $this->resolveImageId($data['image_media_id'] ?? null)
            : null;
        $data['pdf_media_id'] = $type === PopupNoticeContentType::Pdf
            ? $this->resolvePdfId($data, $actor)
            : null;

        // The upload itself is transient: the stored Media id above is
        // what persists, never the UploadedFile.
        unset($data['pdf_upload']);

        // A title is optional now, but a popup still needs something to
        // show: a title, text, an image or a PDF. An entirely empty
        // notice cannot be saved.
        if ($data['title'] === null && blank($data['body']) && $data['image_media_id'] === null && $data['pdf_media_id'] === null) {
            throw ValidationException::withMessages([
                'data.title' => 'Add a title, text, an image or a PDF — a popup needs at least one.',
            ]);
        }

        $linkLabel = trim((string) ($data['link_label'] ?? ''));
        $linkUrl = trim((string) ($data['link_url'] ?? ''));

        if (($linkLabel === '') !== ($linkUrl === '')) {
            throw ValidationException::withMessages([
                'data.link_url' => 'A button needs both a label and an address — fill in both, or leave both empty.',
            ]);
        }

        $data['link_label'] = $linkLabel === '' ? null : mb_substr($linkLabel, 0, 100);
        $data['link_url'] = $linkUrl === '' ? null : mb_substr($linkUrl, 0, 500);

        $showOn = PopupNoticeShowOn::tryFrom((string) ($data['show_on'] ?? ''));

        $data['show_on'] = ($showOn ?? PopupNoticeShowOn::Homepage)->value;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $data['starts_at'] = $this->toDateString($data['starts_at'] ?? null);
        $data['ends_at'] = $this->toDateString($data['ends_at'] ?? null);

        if ($data['starts_at'] !== null && $data['ends_at'] !== null && $data['ends_at'] < $data['starts_at']) {
            throw ValidationException::withMessages([
                'data.ends_at' => 'The last day cannot be before the first day.',
            ]);
        }

        $data['publication_status'] = (PublicationStatus::fromInput($data['publication_status'] ?? null, PublicationStatus::Draft)
            ?? PublicationStatus::Draft)->value;
        $data['updated_by'] = $actor->getKey();
        $data = PublicationSchedule::normalizeScheduledPublication($data);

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

    private function resolveImageId(mixed $mediaId): ?int
    {
        if (blank($mediaId)) {
            return null;
        }

        $exists = Media::query()
            ->whereKey((int) $mediaId)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.image_media_id' => 'Choose a public image from the Media Library. Private images cannot be shown in a popup.',
            ]);
        }

        return (int) $mediaId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolvePdfId(array &$data, User $actor): ?int
    {
        $this->storeUploadedPdf($data, $actor);

        $mediaId = $data['pdf_media_id'] ?? null;

        if (blank($mediaId)) {
            return null;
        }

        $exists = Media::query()
            ->whereKey((int) $mediaId)
            ->where('category', Media::CATEGORY_DOCUMENT)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'data.pdf_media_id' => 'Choose a public PDF from the Media Library. Private documents cannot be shown in a popup.',
            ]);
        }

        return (int) $mediaId;
    }

    /**
     * Store a PDF uploaded in the form as a public Media document and
     * attach it. The upload replaces a library choice made in the same
     * save. A failed store never leaves a stray file behind: the
     * storage service deletes the stored files on failure.
     *
     * @param  array<string, mixed>  $data
     */
    private function storeUploadedPdf(array &$data, User $actor): void
    {
        $upload = $data['pdf_upload'] ?? null;

        if (blank($upload)) {
            return;
        }

        if (! $upload instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'data.pdf_upload' => 'Upload a PDF file.',
            ]);
        }

        try {
            $media = app(MediaStorageService::class)->store($upload, [
                'visibility' => Media::VISIBILITY_PUBLIC,
            ], $actor);
        } catch (MediaValidationException $exception) {
            throw ValidationException::withMessages([
                'data.pdf_upload' => $exception->messages,
            ]);
        }

        $data['pdf_media_id'] = $media->getKey();
    }

    private function toDateString(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse(trim((string) $value))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardPublicationTransition(User $actor, array $data, ?PopupNotice $original): void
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
            abort_unless($actor->can(Permissions::POPUP_NOTICES_PUBLISH), 403);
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
            if ($actor->can(Permissions::POPUP_NOTICES_APPROVE)) {
                return;
            }

            throw ValidationException::withMessages([
                'data.publication_status' => 'Save the notice as a draft first. A user with approval permission must approve it before it can be published.',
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
     * Dates are compared as Y-m-d strings and enums as their values:
     * the normalised payload holds strings while the record holds
     * casts, and a loose comparison across those types would call
     * every save a change.
     *
     * @param  array<string, mixed>  $data
     */
    protected function contentChanged(array $data, PopupNotice $original): bool
    {
        $contentFields = ['title', 'label', 'content_type', 'body', 'image_media_id', 'pdf_media_id', 'link_label', 'link_url', 'show_on', 'is_active'];

        foreach ($contentFields as $field) {
            $value = $data[$field] ?? null;
            $originalValue = $original->getAttribute($field);

            if ($originalValue instanceof \BackedEnum) {
                $originalValue = $originalValue->value;
            }

            if (($value ?? null) != $originalValue) {
                return true;
            }
        }

        foreach (['starts_at', 'ends_at'] as $field) {
            $originalDate = $original->getAttribute($field);
            $originalDate = $originalDate instanceof DateTimeInterface
                ? $originalDate->format('Y-m-d')
                : $originalDate;

            if (($data[$field] ?? null) !== $originalDate) {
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
    protected function guardPublishedContentChange(array &$data, PopupNotice $original): void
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
     * When the save publishes or schedules the notice and the actor holds
     * the approve permission, the publish IS the approval: record the
     * actor as the approver, unless an approval for the unchanged content
     * already stands (then the original approver is kept).
     *
     * @param  array<string, mixed>  $data
     */
    protected function stampApprovalOnPublish(User $actor, array &$data, ?PopupNotice $original): void
    {
        if (! in_array($data['publication_status'] ?? null, [
            PublicationStatus::Published->value,
            PublicationStatus::Scheduled->value,
        ], true)) {
            return;
        }

        if (! $actor->can(Permissions::POPUP_NOTICES_APPROVE)) {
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
