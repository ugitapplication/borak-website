<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\InvestorDocuments\Concerns\PreparesInvestorDocumentData;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateInvestorDocument extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesInvestorDocumentData;

    protected static string $resource = InvestorDocumentResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $data['created_by'] = $actor->getKey();

        return $this->normalizeInvestorDocumentData($data, $actor);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): InvestorDocument {
            /** @var InvestorDocument $document */
            $document = parent::handleRecordCreation($data);

            app(PublicationRecorder::class)->recordStatusChange(
                $document,
                null,
                $document->publication_status->value,
                null,
                $document->published_at,
                $actor,
            );

            return $document;
        });
    }
}
