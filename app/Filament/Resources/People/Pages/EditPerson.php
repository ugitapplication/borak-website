<?php

namespace App\Filament\Resources\People\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\Concerns\PreparesPersonData;
use App\Filament\Resources\People\PersonResource;
use App\Models\ContentRevision;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditPerson extends EditRecord
{
    use PreparesPersonData;

    protected static string $resource = PersonResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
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
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (): string => PersonResource::getUrl('history', ['record' => $this->record]))
                ->visible(fn (): bool => $this->record instanceof Person && ! $this->record->trashed())
                ->authorize('view'),
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Person $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Person $record): bool => ! $record->trashed()),
        ];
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

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Person {
            /** @var Person $record */
            $record = parent::handleRecordUpdate($record, $data);

            // Sync before the revision is recorded, so the snapshot's
            // primary-team slug matches what was just saved.
            $record->syncMemberships($data['memberships'] ?? []);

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
    }
}
