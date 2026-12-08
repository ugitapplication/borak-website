<?php

namespace App\Filament\Resources\People\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\People\Concerns\PreparesPersonData;
use App\Filament\Resources\People\PersonResource;
use App\Models\ContentRevision;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class EditPerson extends EditRecord
{
    // The trait owns the Save label ("Save changes" on a live record,
    // "Save draft" otherwise); alias it so the pill below keeps it.
    use HandlesPendingEdits {
        getSaveFormAction as traitGetSaveFormAction;
    }
    use PreparesPersonData;

    protected static string $resource = PersonResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * Re-read the record and refill the form after a status-card action
     * (publish, submit, unpublish) changes it, so the card immediately
     * shows the new state. Called from the card's actions via the
     * Livewire component.
     */
    public function refreshAfterStatusChange(): void
    {
        $this->record?->refresh();
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        // Pill header actions, like the Pages editor: the one primary
        // action per state lives in the status card; the header keeps
        // the secondary actions, all as pills.
        return [
            $this->publishChangesAction()
                ->extraAttributes(['class' => 'borak-pill-btn']),
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->requiresConfirmation()
                ->modalDescription('The record will appear in the public leadership module immediately. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Person && $this->record->isDraft())
                ->authorize('publish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    try {
                        app(PublicationService::class)->publish($this->getRecord(), $actor);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Publication blocked')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    $this->fillForm();
                }),
            Action::make('unpublish')
                ->label('Unpublish')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->requiresConfirmation()
                ->modalDescription('The record will be hidden from the public leadership module. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Person && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    app(PublicationService::class)->unpublish($this->getRecord(), $actor);

                    $this->fillForm();
                }),
            Action::make('cancel_schedule')
                ->label('Cancel schedule')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning')
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->requiresConfirmation()
                ->modalDescription('The record will stay private as a draft. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Person && $this->record->isScheduled())
                ->authorize('cancelSchedule')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $record = $this->getRecord();

                    abort_unless($record instanceof Person, 403);

                    Gate::authorize('cancelSchedule', $record);

                    $beforeStatus = $record->publication_status->value;
                    $beforePublishedAt = $record->published_at;

                    $record->update([
                        'publication_status' => PublicationStatus::Draft,
                        'updated_by' => Auth::id(),
                    ]);

                    app(PublicationRecorder::class)->recordStatusChange(
                        $record,
                        $beforeStatus,
                        $record->publication_status->value,
                        $beforePublishedAt,
                        $record->published_at,
                        Auth::user(),
                    );

                    Notification::make()
                        ->success()
                        ->title('Schedule cancelled')
                        ->body('The record is now a private draft.')
                        ->send();

                    $this->fillForm();
                }),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->url(fn (): string => PersonResource::getUrl('history', ['record' => $this->record]))
                ->visible(fn (): bool => $this->record instanceof Person && ! $this->record->trashed())
                ->authorize('view'),
            ViewAction::make()
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->authorize('view'),
            RestoreAction::make()
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->authorize('restore')
                ->visible(fn (Person $record): bool => $record->trashed()),
            DeleteAction::make()
                ->extraAttributes(['class' => 'borak-pill-btn'])
                ->authorize('delete')
                ->visible(fn (Person $record): bool => ! $record->trashed()),
        ];
    }

    /**
     * The Save button is a pill, like the Pages editor. The label still
     * comes from the trait ("Save changes" on a live record).
     */
    protected function getSaveFormAction(): Action
    {
        return $this->traitGetSaveFormAction()
            ->extraAttributes(['class' => 'borak-pill-btn']);
    }

    /**
     * On a narrow screen the sticky bar fits in one row: Save stays
     * visible and Cancel moves into a "More actions" overflow menu —
     * the same treatment as the Pages editor.
     *
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction()
                ->extraAttributes(['class' => 'max-sm:hidden']),
            ActionGroup::make([
                $this->getCancelFormAction()->name('cancel_overflow'),
            ])
                ->label('More actions')
                ->icon(Heroicon::OutlinedEllipsisHorizontal)
                ->color('gray')
                ->button()
                ->extraDropdownAttributes(['class' => 'sm:hidden']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if ($this->record instanceof Person && $this->record->publication_status === PublicationStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($this->record->published_at);
        }

        // A Changed record reopens with its pending edits, not the live
        // content, so the editor keeps working on what they last saved.
        if ($this->record instanceof Person) {
            $data = PendingChanges::formDataFor($this->record, $data);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return $this->normalizePersonData($data, $actor, $this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && $record instanceof Person, 403);

        $beforeStatus = $record->publication_status?->value;
        $beforePublishedAt = $record->published_at;

        // A directly-uploaded message PDF is stored before the record
        // write; if the write then fails, the media is discarded so no
        // orphan is left behind.
        $uploadedDocument = $this->storeMessageDocumentUpload($actor);

        if ($uploadedDocument !== null) {
            $data['message_document_media_id'] = $uploadedDocument->getKey();
        }

        try {
            return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Person {
                // A live record keeps its public content: the edits are held
                // as pending changes and the live row is never touched.
                if ($record instanceof Person && $this->isPendingSave($record, $data)) {
                    return $this->savePendingEdits($record, $data, $actor, $beforeStatus, $beforePublishedAt);
                }

                /** @var Person $record */
                $record = parent::handleRecordUpdate($record, $data);

                // Sync before the revision is recorded, so the snapshot's
                // primary-team slug matches what was just saved.
                $record->syncMemberships($data['memberships'] ?? []);

                if (($data['committees'] ?? null) !== null) {
                    $this->syncPersonCommittees($record, $data['committees']);
                }

                app(ContentRevisionRecorder::class)->record(
                    $record,
                    $actor,
                    null,
                    ContentRevision::ORIGIN_SAVE,
                );

                $willBeExposed = $record->publication_status === PublicationStatus::Published
                    || $record->publication_status === PublicationStatus::Scheduled;
                $wasExposed = in_array($beforeStatus, [PublicationStatus::Published->value, PublicationStatus::Scheduled->value], true);

                // The approval gate runs only when this save newly exposes the
                // record (draft → published/scheduled). An edit to a record
                // that is already live saves normally; the approval turns stale
                // until it is approved again. Gating every edit on the approved
                // fingerprint made a published record uneditable.
                if ($willBeExposed && ! $wasExposed) {
                    app(ReviewIntegrity::class)->assertPublishable($record, 'data.name');
                }

                app(PublicationRecorder::class)->recordStatusChange(
                    $record,
                    $beforeStatus,
                    $record->publication_status->value,
                    $beforePublishedAt,
                    $record->published_at,
                    $actor,
                );

                return $record;
            });
        } catch (Throwable $exception) {
            $this->discardUploadedMedia($uploadedDocument);

            throw $exception;
        }
    }
}
