<?php

namespace App\Support\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Permissions;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewIntegrity;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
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
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
     * @return array<int, string>
     */
    public function readiness(Model $record, User $actor): array
    {
        if ($record instanceof Page) {
            return $this->pageBlockers($record);
        }

        if ($record instanceof Project) {
            return blank($record->short_description)
                ? ['Add a short description before publishing. The short description is shown in listings.']
                : [];
        }

        if ($record instanceof Person) {
            return $this->validatorBlockers(
                fn () => app(ReviewIntegrity::class)->assertPublishable($record, 'data.name'),
            );
        }

        if ($record instanceof InvestorDocument || $record instanceof Committee || $record instanceof GovernanceContent) {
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
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
     *
     * @throws ValidationException When a readiness blocker stops publication.
     */
    public function publish(Model $record, User $actor): void
    {
        Gate::authorize('publish', $record);

        $blockers = $this->readiness($record, $actor);

        if ($blockers !== []) {
            throw ValidationException::withMessages(['publication' => $blockers[0]]);
        }

        // Publishing by an approver IS the approval: record it, so the
        // published document, committee or governance page is never left
        // unapproved.
        if (($record instanceof InvestorDocument || $record instanceof Committee || $record instanceof GovernanceContent)
            && ! $record->isApproved()
            && $actor->can($this->approvePermission($record))) {
            $record->forceFill([
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ])->save();
        }

        $this->transition($record, true, $actor);
    }

    /**
     * Return the record to draft.
     *
     * @param  Page|Project|Person|InvestorDocument|Committee|GovernanceContent  $record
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
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
     * @return array<int, string>
     */
    private function pageBlockers(Page $page): array
    {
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
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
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
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
     */
    private function statusValue(Model $record): ?string
    {
        if ($record instanceof Page) {
            return $record->status?->value;
        }

        return $record->publication_status?->value;
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
     */
    private function label(Model $record): string
    {
        return match (true) {
            $record instanceof Page => 'Page',
            $record instanceof Project => 'Project',
            $record instanceof Person => 'Leadership record',
            $record instanceof InvestorDocument => 'Document',
            $record instanceof Committee => 'Committee',
            default => 'Record',
        };
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
     */
    private function unpublishTitle(Model $record, string $label): string
    {
        // Pages already said "Page unpublished"; every other type says
        // "<label> returned to draft". Keep both wordings as they are.
        return $record instanceof Page ? 'Page unpublished' : $label.' returned to draft';
    }

    /**
     * @param  Page|Project|Person|InvestorDocument|Committee  $record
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

    private function approvePermission(InvestorDocument|Committee|GovernanceContent $record): string
    {
        return match (true) {
            $record instanceof InvestorDocument => Permissions::INVESTOR_DOCUMENTS_APPROVE,
            $record instanceof Committee => Permissions::COMMITTEES_APPROVE,
            $record instanceof GovernanceContent => Permissions::GOVERNANCE_CONTENTS_APPROVE,
        };
    }
}
