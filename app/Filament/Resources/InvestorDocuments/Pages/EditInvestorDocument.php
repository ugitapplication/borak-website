<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Resources\InvestorDocuments\Concerns\PreparesInvestorDocumentData;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditInvestorDocument extends EditRecord
{
    use PreparesInvestorDocumentData;

    protected static string $resource = InvestorDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (InvestorDocument $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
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

        return $this->normalizeInvestorDocumentData($data, $actor, $this->record);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && $record instanceof InvestorDocument, 403);

        $beforeStatus = $record->publication_status?->value;
        $beforePublishedAt = $record->published_at;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): InvestorDocument {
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
