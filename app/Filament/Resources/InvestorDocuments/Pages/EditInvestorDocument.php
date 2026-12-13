<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\InvestorDocuments\Concerns\PreparesInvestorDocumentData;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\PublicationService;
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
use Illuminate\Validation\ValidationException;

class EditInvestorDocument extends EditRecord
{
    use HandlesPendingEdits;
    use PreparesInvestorDocumentData;

    protected static string $resource = InvestorDocumentResource::class;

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
                ->modalDescription('The document will appear on the public Investors or Governance page immediately. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof InvestorDocument && $this->record->isDraft())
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
                ->modalDescription('The document will be hidden from the public site. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof InvestorDocument && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    app(PublicationService::class)->unpublish($this->getRecord(), $actor);

                    $this->fillForm();
                }),
            ViewAction::make()
                ->authorize('view'),
            ActionGroup::make([
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (InvestorDocument $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete')
                    ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
            ])
                ->label('More')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if ($this->record instanceof InvestorDocument && $this->record->publication_status === PublicationStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($this->record->published_at);
        }

        // A Changed document reopens with its pending edits, not the live
        // content, so the editor keeps working on what they last saved.
        if ($this->record instanceof InvestorDocument) {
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

        return $this->normalizeInvestorDocumentData($data, $actor, $this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && $record instanceof InvestorDocument, 403);

        $beforeStatus = $record->publication_status?->value;
        $beforePublishedAt = $record->published_at;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): InvestorDocument {
            // A live document keeps its public content: the edits are held
            // as pending changes and the live row is never touched.
            if ($record instanceof InvestorDocument && $this->isPendingSave($record, $data)) {
                return $this->savePendingEdits($record, $data, $actor, $beforeStatus, $beforePublishedAt);
            }

            /** @var InvestorDocument $record */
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
