<?php

namespace App\Filament\Resources\Committees\Pages;

use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\Committees\Concerns\PreparesCommitteeData;
use App\Models\Committee;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditCommittee extends EditRecord
{
    use PreparesCommitteeData;

    protected static string $resource = CommitteeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Committee $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Committee $record): bool => ! $record->trashed()),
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

        return $this->normalizeCommitteeData($data, $actor, $this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && $record instanceof Committee, 403);

        $beforeStatus = $record->publication_status?->value;
        $beforePublishedAt = $record->published_at;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Committee {
            /** @var Committee $record */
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
