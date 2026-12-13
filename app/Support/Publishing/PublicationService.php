<?php

namespace App\Support\Publishing;

use App\Enums\PageStatus;
use App\Enums\PopupNoticeContentType;
use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\User;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\PendingChanges;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The single implementation of publishing and unpublishing a record.
 *
 * Table row actions and edit-page header actions both call this service,
 * so the two places can never drift apart. The readiness checks here are
 * the same checks publish runs: the publishing-status panel reads them
 * through readiness(), the publish action enforces them.
 */
final class PublicationService
{
    /**
     * Blockers that stop this record from being published, as plain
     * messages. Empty means the record is ready to publish.
     *
     * For a Changed record the checks read the PENDING content — the
     * content that would actually go live — not the old live row.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     * @return array<int, string>
     */
    public function readiness(Model $record, User $actor): array
    {
        if ($record instanceof Page) {
            // The review gate used to run on the form save that published
            // a page; saving never publishes any more, so the gate has to
            // run here, on the publish path itself. Only a page with
            // "requires review" switched on is gated — and then only when
            // the content going live matches an approval exactly.
            return array_merge(
                $this->validatorBlockers(
                    fn () => app(ReviewIntegrity::class)->assertPublishable($record, 'data.content'),
                ),
                $this->pageBlockers($record),
            );
        }

        if ($record instanceof Project) {
            // The review gate used to run on the form save that published
            // a project; saving never publishes any more, so the gate has
            // to run here, on the publish path itself — exactly as it
            // does for pages. Only a project with "requires review"
            // switched on is gated — and then only when the content
            // going live matches an approval exactly.
            $description = $record->isChanged()
                ? (PendingChanges::effectiveSnapshot($record)['fields']['short_description'] ?? null)
                : $record->short_description;

            return array_merge(
                $this->validatorBlockers(
                    fn () => app(ReviewIntegrity::class)->assertPublishable($record, 'data.content'),
                ),
                blank($description)
                    ? ['Add a short description before publishing. The short description is shown in listings.']
                    : [],
            );
        }

        if ($record instanceof Person) {
            return $this->validatorBlockers(
                fn () => app(ReviewIntegrity::class)->assertPublishable($record, 'data.name'),
            );
        }

        if ($record instanceof InvestorDocument) {
            // A document is only worth publishing when a public PDF is
            // attached: without a file the public card has nothing to
            // download, and a private file would 403 the download
            // route. For a Changed record the check reads the pending
            // media_id — the file that would actually go live — not the
            // old live row.
            $mediaId = $record->isChanged()
                ? (PendingChanges::effectiveSnapshot($record)['fields']['media_id'] ?? null)
                : $record->media_id;

            $media = $mediaId !== null ? Media::query()->find($mediaId) : null;

            return array_merge(
                $this->validatorBlockers(
                    fn () => app(MakerCheckerGate::class)->assertPublishable($record, $actor),
                ),
                $media === null || ! $media->isPublic()
                    ? ['Attach the PDF before publishing.']
                    : [],
            );
        }

        if ($record instanceof PopupNotice) {
            // A notice is only worth publishing when its content is
            // complete for its type: text needs words, an image notice
            // needs a public image, a PDF notice needs a public PDF.
            // For a Changed record the check reads the pending content
            // — what would actually go live — not the old live row.
            $fields = $record->isChanged()
                ? (PendingChanges::effectiveSnapshot($record)['fields'] ?? [])
                : null;
            $value = fn (string $key) => $fields !== null
                ? ($fields[$key] ?? null)
                : $record->getAttribute($key);

            $type = $value('content_type');
            $type = $type instanceof PopupNoticeContentType ? $type->value : $type;

            $contentBlocker = match ($type) {
                PopupNoticeContentType::Text->value => blank($value('body'))
                    ? 'Add the notice text before publishing.'
                    : null,
                PopupNoticeContentType::Image->value => $this->popupNoticeMediaBlocker($value('image_media_id'), 'image'),
                PopupNoticeContentType::Pdf->value => $this->popupNoticeMediaBlocker($value('pdf_media_id'), 'PDF'),
                default => 'Choose what kind of content this notice shows before publishing.',
            };

            return array_merge(
                $this->validatorBlockers(
                    fn () => app(MakerCheckerGate::class)->assertPublishable($record, $actor),
                ),
                $contentBlocker !== null ? [$contentBlocker] : [],
            );
        }

        if ($record instanceof Committee || $record instanceof GovernanceContent) {
            return $this->validatorBlockers(
                fn () => app(MakerCheckerGate::class)->assertPublishable($record, $actor),
            );
        }

        return [];
    }

    /**
     * Publish the record: authorize, enforce readiness, stamp approval
     * when an approver publishes, transition the status and notify.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     *
     * @throws ValidationException When a readiness blocker stops publication.
     */
    public function publish(Model $record, User $actor): void
    {
        Gate::authorize('publish', $record);

        // A Changed record is published through Publish changes, which
        // applies the pending edits. A plain publish must never silently
        // discard them or publish the old live content as if it were new.
        if (method_exists($record, 'isChanged') && $record->isChanged()) {
            throw ValidationException::withMessages([
                'publication' => 'This record has unpublished edits. Use Publish changes to make them live.',
            ]);
        }

        $blockers = $this->readiness($record, $actor);

        if ($blockers !== []) {
            throw ValidationException::withMessages(['publication' => $blockers[0]]);
        }

        // Publishing by an approver IS the approval: record it, so the
        // published record is never left unapproved.
        $this->stampApprovalIfApprover($record, $actor);

        $this->transition($record, true, $actor);
    }

    /**
     * Publish the pending edits of a Changed record: apply the pending
     * revision to the live row, keep the original publication date, and
     * return the status to Published. Approval is gated on the pending
     * content (see readiness): only a record with "requires review"
     * switched on stays blocked without an approval, and an approver
     * publishing stamps the approval, exactly as a first-time publish
     * does.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     *
     * @throws ValidationException When there are no pending edits, or a readiness blocker stops publication.
     */
    public function publishChanges(Model $record, User $actor): void
    {
        Gate::authorize('publish', $record);

        if (! method_exists($record, 'isChanged') || ! PendingChanges::hasPendingChanges($record)) {
            throw ValidationException::withMessages([
                'publication' => 'There are no unpublished edits to publish.',
            ]);
        }

        $pending = PendingChanges::pendingRevisionFor($record);

        if ($pending === null) {
            throw ValidationException::withMessages([
                'publication' => 'There are no unpublished edits to publish.',
            ]);
        }

        $blockers = $this->readiness($record, $actor);

        if ($blockers !== []) {
            throw ValidationException::withMessages(['publication' => $blockers[0]]);
        }

        // Publishing by an approver IS the approval: record it, so the
        // published edits are never left unapproved.
        $this->stampApprovalIfApprover($record, $actor);

        $beforeStatus = $this->statusValue($record);
        $beforePublishedAt = $record->published_at;

        DB::transaction(function () use ($record, $actor, $pending): void {
            app(ContentRevisionRestorer::class)->restore(
                $pending,
                $actor,
                assertPublishable: false,
                summary: 'Published pending edits from revision #'.$pending->revision_number.'.',
            );

            // The status returns to Published; published_at is left alone
            // so the record keeps its original publication date.
            if ($record instanceof Page) {
                $record->update([
                    'status' => PageStatus::Published,
                    'updated_by' => $actor->getKey(),
                ]);
            } else {
                $record->update([
                    'publication_status' => PublicationStatus::Published,
                    'updated_by' => $actor->getKey(),
                ]);
            }
        });

        $record->refresh();

        app(PublicationRecorder::class)->recordStatusChange(
            $record,
            $beforeStatus,
            $this->statusValue($record),
            $beforePublishedAt,
            $record->published_at,
            $actor,
        );

        Notification::make()
            ->success()
            ->title($this->label($record).' changes published')
            ->body('The latest edits are now live on the public site.')
            ->send();
    }

    /**
     * Return the record to draft.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    public function unpublish(Model $record, User $actor): void
    {
        Gate::authorize('unpublish', $record);

        // The homepage can never be taken down: unpublishing it serves
        // the bare fallback page to every visitor. The action is hidden
        // for the homepage, and this is the safety net for any other path.
        if ($record instanceof Page && $record->isHomepage()) {
            throw ValidationException::withMessages([
                'status' => 'The homepage must stay published — it is the front door of the site.',
            ]);
        }

        $this->transition($record, false, $actor);
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     * @return array<int, string>
     */
    private function pageBlockers(Page $page): array
    {
        // For a Changed page the blocks that would go live are the
        // pending ones, and the pending edit may even have switched the
        // content type — read both from the effective snapshot.
        if ($page->isChanged()) {
            $snapshot = PendingChanges::effectiveSnapshot($page);

            if (($snapshot['content_type'] ?? null) !== Page::CONTENT_TYPE_BLOCKS) {
                return [];
            }

            return $this->validatorBlockers(
                fn () => app(PageDocumentValidator::class)->assertBlocksPublishable(
                    collect($snapshot['blocks'] ?? [])
                        ->map(static fn (array $block): array => [
                            'block_type' => (string) $block['block_type'],
                            'config' => is_array($block['config'] ?? null) ? $block['config'] : [],
                            'is_enabled' => (bool) ($block['is_enabled'] ?? true),
                        ])->all(),
                ),
            );
        }

        if ($page->content_type !== Page::CONTENT_TYPE_BLOCKS) {
            return [];
        }

        // Draft saves are lenient, so a blocks page may hold incomplete
        // blocks — but nothing may go public until every enabled block
        // is complete.
        return $this->validatorBlockers(
            fn () => app(PageDocumentValidator::class)->assertBlocksPublishable(
                $page->blocks()->get()->map(static fn ($block): array => [
                    'block_type' => (string) $block->block_type,
                    'config' => is_array($block->config) ? $block->config : [],
                    'is_enabled' => (bool) $block->is_enabled,
                ])->all(),
            ),
        );
    }

    /**
     * The media check for one popup notice type: the file must exist
     * and be public, or the notice has nothing to show.
     */
    private function popupNoticeMediaBlocker(mixed $mediaId, string $kind): ?string
    {
        $media = $mediaId !== null ? Media::query()->find($mediaId) : null;

        if ($media === null || ! $media->isPublic()) {
            return $kind === 'image'
                ? 'Choose a public image before publishing.'
                : 'Attach the PDF before publishing.';
        }

        return null;
    }

    /**
     * Run a validator that throws on failure and return its messages as
     * plain blocker strings.
     *
     * @return array<int, string>
     */
    private function validatorBlockers(callable $check): array
    {
        try {
            $check();
        } catch (ValidationException $exception) {
            return collect($exception->errors())->flatten()->values()->all();
        }

        return [];
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function transition(Model $record, bool $publish, User $actor): void
    {
        $beforeStatus = $this->statusValue($record);
        $beforePublishedAt = $record->published_at;

        if ($record instanceof Page) {
            $record->update([
                'status' => $publish ? PageStatus::Published : PageStatus::Draft,
                'published_at' => $publish ? now() : null,
                'updated_by' => $actor->getKey(),
            ]);
        } else {
            $record->update([
                'publication_status' => $publish ? PublicationStatus::Published : PublicationStatus::Draft,
                'published_at' => $publish ? now() : null,
                'updated_by' => $actor->getKey(),
            ]);
        }

        app(PublicationRecorder::class)->recordStatusChange(
            $record,
            $beforeStatus,
            $this->statusValue($record),
            $beforePublishedAt,
            $record->published_at,
            $actor,
        );

        $label = $this->label($record);

        $notification = Notification::make()
            ->success()
            ->title($publish ? $label.' published' : $this->unpublishTitle($record, $label));

        $body = $this->notificationBody($record, $publish);

        if ($body !== null) {
            $notification->body($body);
        }

        $notification->send();
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function statusValue(Model $record): ?string
    {
        if ($record instanceof Page) {
            return $record->status?->value;
        }

        return $record->publication_status?->value;
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function label(Model $record): string
    {
        return match (true) {
            $record instanceof Page => 'Page',
            $record instanceof Project => 'Project',
            $record instanceof Person => 'Leadership record',
            $record instanceof InvestorDocument => 'Document',
            $record instanceof Committee => 'Committee',
            $record instanceof GovernanceContent => 'Governance page',
            $record instanceof PopupNotice => 'Popup notice',
            default => 'Record',
        };
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function unpublishTitle(Model $record, string $label): string
    {
        // Pages already said "Page unpublished"; every other type says
        // "<label> returned to draft". Keep both wordings as they are.
        return $record instanceof Page ? 'Page unpublished' : $label.' returned to draft';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function notificationBody(Model $record, bool $publish): ?string
    {
        if ($record instanceof Page) {
            return $publish
                ? 'The page is now publicly accessible.'
                : 'The page is now hidden from public visitors.';
        }

        if ($record instanceof Project) {
            return $publish
                ? 'The project is now publicly visible.'
                : 'The project is no longer publicly visible.';
        }

        return null;
    }

    /**
     * Publishing by an approver IS the approval: stamp it on the record
     * so the published content is never left unapproved. The gate is
     * purely permission-based — any user holding the type's approve
     * permission stamps the approval, whatever role they hold — and a
     * record that already carries an approval is left untouched.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice  $record
     */
    private function stampApprovalIfApprover(Model $record, User $actor): void
    {
        if (! method_exists($record, 'isApproved')) {
            return;
        }

        if (! $actor->can($this->approvePermission($record))) {
            return;
        }

        if (! $record->isApproved()) {
            $record->forceFill([
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ])->save();
        }

        // The column stamp alone leaves the review event log stale: the
        // Saved-state panel reads the log, never the columns, so without
        // an event for this content it keeps reporting the older approval
        // as outdated right after a direct publish. Record the approval
        // the publisher just gave, bound to the exact revision going
        // live. The maker-checker trio has no review event log — its
        // panel reads the columns — so it is skipped here.
        if ($record instanceof Page || $record instanceof Project || $record instanceof Person) {
            app(ReviewService::class)->recordDirectPublishApproval($record, $actor);
        }
    }

    private function approvePermission(Page|Project|Person|InvestorDocument|Committee|GovernanceContent|PopupNotice $record): string
    {
        return match (true) {
            $record instanceof Page => Permissions::PAGES_APPROVE,
            $record instanceof Project => Permissions::PROJECTS_APPROVE,
            $record instanceof Person => Permissions::PEOPLE_APPROVE,
            $record instanceof InvestorDocument => Permissions::INVESTOR_DOCUMENTS_APPROVE,
            $record instanceof Committee => Permissions::COMMITTEES_APPROVE,
            $record instanceof GovernanceContent => Permissions::GOVERNANCE_CONTENTS_APPROVE,
            $record instanceof PopupNotice => Permissions::POPUP_NOTICES_APPROVE,
        };
    }
}
