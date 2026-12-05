<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\People\Concerns\PreparesPersonData;
use App\Filament\Resources\People\PersonResource;
use App\Models\ContentRevision;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Revisions\ContentRevisionRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreatePerson extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesPersonData;

    protected static string $resource = PersonResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $data = $this->normalizePersonData($data, $actor);
        $data['created_by'] = $actor->getKey();

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): Person {
            /** @var Person $person */
            $person = parent::handleRecordCreation($data);

            // Sync before the revision is recorded, so the snapshot's
            // primary-team slug matches what was just saved.
            $person->syncMemberships($data['memberships'] ?? []);

            app(ContentRevisionRecorder::class)->record(
                $person,
                $actor,
                'Leadership record created.',
                ContentRevision::ORIGIN_CREATE,
            );

            app(PublicationRecorder::class)->recordStatusChange(
                $person,
                null,
                $person->publication_status->value,
                null,
                $person->published_at,
                $actor,
            );

            return $person;
        });
    }
}
