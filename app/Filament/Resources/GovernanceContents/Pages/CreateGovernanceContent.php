<?php

namespace App\Filament\Resources\GovernanceContents\Pages;

use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\GovernanceContents\Concerns\PreparesGovernanceContentData;
use App\Filament\Resources\GovernanceContents\GovernanceContentResource;
use App\Models\GovernanceContent;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateGovernanceContent extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesGovernanceContentData;

    protected static string $resource = GovernanceContentResource::class;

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

        return $this->normalizeGovernanceContentData($data, $actor);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): GovernanceContent {
            /** @var GovernanceContent $content */
            $content = parent::handleRecordCreation($data);

            app(PublicationRecorder::class)->recordStatusChange(
                $content,
                null,
                $content->publication_status->value,
                null,
                $content->published_at,
                $actor,
            );

            return $content;
        });
    }
}
