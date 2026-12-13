<?php

namespace App\Filament\Resources\PopupNotices\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\PopupNotices\Concerns\PreparesPopupNoticeData;
use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\PublicationService;
use App\Support\Revisions\PendingChanges;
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

class EditPopupNotice extends EditRecord
{
    use HandlesPendingEdits;
    use PreparesPopupNoticeData;

    protected static string $resource = PopupNoticeResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            $this->publishChangesAction(),
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('The notice will pop up on the public site immediately. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof PopupNotice && $this->record->isDraft())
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
                ->modalDescription('The notice will stop popping up on the public site. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof PopupNotice && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    app(PublicationService::class)->unpublish($this->getRecord(), $actor);

                    $this->fillForm();
                }),
            Action::make('preview_popup')
                ->label('Preview popup')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (): string => route('home', ['preview_popup_notice' => $this->record->getKey()]), shouldOpenInNewTab: true),
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (PopupNotice $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (PopupNotice $record): bool => ! $record->trashed()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if ($this->record instanceof PopupNotice && $this->record->publication_status === PublicationStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($this->record->published_at);
        }

        // A Changed record reopens with its pending edits, not the live
        // content, so the editor keeps working on what they last saved.
        if ($this->record instanceof PopupNotice) {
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

        return $this->normalizePopupNoticeData($data, $actor, $this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && $record instanceof PopupNotice, 403);

        $beforeStatus = $record->publication_status?->value;
        $beforePublishedAt = $record->published_at;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): PopupNotice {
            // A live record keeps its public content: the edits are held
            // as pending changes and the live row is never touched.
            if ($record instanceof PopupNotice && $this->isPendingSave($record, $data)) {
                return $this->savePendingEdits($record, $data, $actor, $beforeStatus, $beforePublishedAt);
            }

            /** @var PopupNotice $record */
            $record = parent::handleRecordUpdate($record, $data);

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
