<?php

namespace App\Filament\Resources\People\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\Concerns\PreparesPersonData;
use App\Filament\Resources\People\PersonResource;
use App\Models\ContentRevision;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditPerson extends EditRecord
{
    use PreparesPersonData;

    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

            $newRevision = app(ContentRevisionRecorder::class)->record(
                $record,
                $actor,
                null,
                ContentRevision::ORIGIN_SAVE,
            );

            $willBeExposed = $record->publication_status === PublicationStatus::Published
                || $record->publication_status === PublicationStatus::Scheduled;
            $wasExposed = in_array($beforeStatus, [PublicationStatus::Published->value, PublicationStatus::Scheduled->value], true);

            if ($willBeExposed && (! $wasExposed || $newRevision !== null)) {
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
