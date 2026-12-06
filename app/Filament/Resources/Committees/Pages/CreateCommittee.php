<?php

namespace App\Filament\Resources\Committees\Pages;

use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\Committees\Concerns\PreparesCommitteeData;
use App\Models\Committee;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateCommittee extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesCommitteeData;

    protected static string $resource = CommitteeResource::class;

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

        return $this->normalizeCommitteeData($data, $actor);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): Committee {
            /** @var Committee $committee */
            $committee = parent::handleRecordCreation($data);

            $committee->syncMembers($data['members'] ?? []);

            app(PublicationRecorder::class)->recordStatusChange(
                $committee,
                null,
                $committee->publication_status->value,
                null,
                $committee->published_at,
                $actor,
            );

            return $committee;
        });
    }
}
