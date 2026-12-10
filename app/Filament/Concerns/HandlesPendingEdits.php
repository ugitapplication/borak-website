<?php

namespace App\Filament\Concerns;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingSnapshotBuilder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * The "Changed" state, shared by the six publishable Edit pages (and
 * the "Save draft" label, shared with their Create pages).
 *
 * Saving never publishes: a save of a live record holds the edits as a
 * pending revision and moves the record to Changed; the public site
 * keeps showing the old content until "Publish changes" applies them.
 * A save that returns the record to draft or schedules it takes the
 * normal live path instead. The save button reads "Save changes" on a
 * live record — "Save draft" only promises a draft, which is wrong
 * once the record is already public.
 */
trait HandlesPendingEdits
{
    protected function getSaveFormAction(): Action
    {
        $hasFormWrapper = $this->hasFormWrapper();

        return Action::make('save')
            ->label(fn (): string => $this->recordIsLive() ? 'Save changes' : 'Save draft')
            ->submit($hasFormWrapper ? $this->getSubmitFormLivewireMethodName() : null)
            ->action($hasFormWrapper ? null : $this->getSubmitFormLivewireMethodName())
            ->keyBindings(['mod+s']);
    }

    /**
     * Whether the record being edited is already live — published, or
     * live with pending edits — so the save button promises "Save
     * changes" instead of "Save draft".
     */
    private function recordIsLive(): bool
    {
        $record = $this->record ?? null;

        if (! $record instanceof Model) {
            return false;
        }

        return (method_exists($record, 'isPublished') && $record->isPublished())
            || (method_exists($record, 'isChanged') && $record->isChanged());
    }

    protected function getCreateFormAction(): Action
    {
        $hasFormWrapper = $this->hasFormWrapper();

        return Action::make('create')
            ->label('Save draft')
            ->submit($hasFormWrapper ? $this->getSubmitFormLivewireMethodName() : null)
            ->action($hasFormWrapper ? null : $this->getSubmitFormLivewireMethodName())
            ->keyBindings(['mod+s']);
    }

    /**
     * The "Publish changes" header action for a Changed record: applies
     * the pending edits to the live site. Saving first (like the Publish
     * action) picks up any edits the editor has not saved yet.
     */
    protected function publishChangesAction(): Action
    {
        return Action::make('publish_changes')
            ->label('Publish changes')
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History.')
            ->visible(fn (): bool => $this->record !== null && method_exists($this->record, 'isChanged') && $this->record->isChanged())
            ->authorize('publish')
            ->action(function (): void {
                $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                try {
                    app(PublicationService::class)->publishChanges($this->getRecord(), $actor);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('Publication blocked')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();

                    return;
                }

                $this->fillForm();
            });
    }

    /**
     * Whether this save must hold the edits as pending instead of
     * writing them to the live row: the record is already live and the
     * resolved status keeps it live.
     *
     * @param  array<string, mixed>  $data  Normalized form data.
     */
    protected function isPendingSave(Model $record, array $data): bool
    {
        $live = (method_exists($record, 'isPublished') && $record->isPublished())
            || (method_exists($record, 'isChanged') && $record->isChanged());

        if (! $live) {
            return false;
        }

        $status = $data['status'] ?? $data['publication_status'] ?? null;
        $status = $status instanceof BackedEnum ? $status->value : $status;

        return in_array($status, [PublicationStatus::Published->value, PublicationStatus::Changed->value], true);
    }

    /**
     * Hold the edits as a pending revision and move the record to
     * Changed — or back to Published when the edits match the live
     * content. Only the status, the audit columns and the non-content
     * fields the review snapshot never tracked are written to the live
     * row; the content itself stays exactly as it was.
     *
     * @param  array<string, mixed>  $data  Normalized form data.
     * @param  array<string, mixed>  $extra  Type-specific snapshot payloads (see PendingSnapshotBuilder::forRecord).
     */
    protected function savePendingEdits(Model $record, array $data, User $actor, ?string $beforeStatus, mixed $beforePublishedAt, array $extra = []): Model
    {
        $snapshot = PendingSnapshotBuilder::forRecord($record, $data, $extra);

        $pending = app(ContentRevisionRecorder::class)->recordSnapshot(
            $record,
            $actor,
            $snapshot,
            'Edits saved, awaiting publication.',
        );

        $liveFields = $this->liveFieldsForPendingSave($record, $data);
        $liveChanged = $this->liveFieldsChanged($record, $liveFields);

        $updates = array_merge($liveFields, ['updated_by' => $actor->getKey()]);

        if ($pending !== null) {
            $this->setStatus($updates, $record, 'changed');

            // The approval covered the old live content, not these edits.
            // Every publishable type carries an approval stamp, so void
            // it for all of them — not just the maker-checker trio.
            if (method_exists($record, 'isApproved')) {
                $updates['approved_by'] = null;
                $updates['approved_at'] = null;
            }

            // Write only the pending-save columns: Filament dehydrates
            // relationship fields onto the in-memory record (a BelongsTo
            // select associates/dissociates before the save runs), so a
            // plain $record->update() would also flush those form edits
            // to the live row and defeat the pending mechanism.
            $record->newQuery()->whereKey($record->getKey())->update($updates);
            $record->refresh();

            app(PublicationRecorder::class)->recordStatusChange(
                $record,
                $beforeStatus,
                $this->statusValueOf($record),
                $beforePublishedAt,
                $record->published_at,
                $actor,
            );

            Notification::make()
                ->info()
                ->title('Saved as pending changes')
                ->body('The live site is unchanged. Press Publish changes to make these edits live.')
                ->send();

            return $record;
        }

        // The edits match the live content: nothing is pending. A Changed
        // record whose edits were reverted goes back to Published; a
        // Published record saved untouched simply stays Published.
        $this->setStatus($updates, $record, 'published');
        // Same as above: write only these columns, never the form edits
        // Filament dehydrated onto the in-memory record.
        $record->newQuery()->whereKey($record->getKey())->update($updates);
        $record->refresh();

        if ($beforeStatus === PublicationStatus::Changed->value) {
            app(PublicationRecorder::class)->record(
                $record,
                PublicationEventType::ChangesDiscarded,
                $actor,
            );
        }

        Notification::make()
            ->info()
            ->title('Saved')
            ->body($liveChanged
                ? 'The non-content details were saved live. Nothing else changed, so there is nothing waiting to publish.'
                : 'Your edits match the live content, so there is nothing waiting to publish.')
            ->send();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $updates
     */
    private function setStatus(array &$updates, Model $record, string $status): void
    {
        if ($record instanceof Page) {
            $updates['status'] = $status === 'changed' ? PageStatus::Changed : PageStatus::Published;
        } else {
            $updates['publication_status'] = $status === 'changed' ? PublicationStatus::Changed : PublicationStatus::Published;
        }
    }

    private function statusValueOf(Model $record): ?string
    {
        if ($record instanceof Page) {
            return $record->status?->value;
        }

        return $record->publication_status?->value;
    }

    /**
     * Non-content columns that still save live on a pending save,
     * because the review snapshot never tracked them: the Person slug
     * (a web-address change, never review-gated) and the Project
     * progress mode and manual percentage (operational, tracked by
     * their own audit trail).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function liveFieldsForPendingSave(Model $record, array $data): array
    {
        if ($record instanceof Person) {
            return array_filter([
                'slug' => $data['slug'] ?? null,
            ], static fn ($value): bool => $value !== null);
        }

        if ($record instanceof Project) {
            return array_filter([
                'progress_calculation_mode' => $data['progress_calculation_mode'] ?? null,
                'manual_progress_percentage' => $data['manual_progress_percentage'] ?? null,
            ], static fn ($value): bool => $value !== null);
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $liveFields
     */
    private function liveFieldsChanged(Model $record, array $liveFields): bool
    {
        foreach ($liveFields as $field => $value) {
            $current = $record->getAttribute($field);
            $current = $current instanceof BackedEnum ? $current->value : $current;

            if ((string) $current !== (string) $value) {
                return true;
            }
        }

        return false;
    }
}
