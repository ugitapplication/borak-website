<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\Concerns\PreparesProjectData;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;

class EditProject extends EditRecord
{
    use PreparesProjectData;

    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('restore')
                ->visible(fn (Project $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Project $record): bool => ! $record->trashed()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        $record = $this->getRecord();

        if (! $record instanceof Project) {
            return $data;
        }

        return $this->fillMediaSelections($data, $record);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        [$slug, $projectStatus, $publicationStatus] = $this->normalizeSlugAndStatuses($data);

        $data['slug'] = $slug;
        $data['project_status'] = $projectStatus->value;
        $data['publication_status'] = $publicationStatus->value;
        $data['updated_by'] = $actor->getKey();

        $data = $this->extractMediaSelections($data);

        $candidate = $this->record->replicate();
        $candidate->fill($data);

        $this->guardPublicationTransition($actor, $candidate, $this->record);

        return $data;
    }

    /**
     * Update the Project and its media references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the Project update back.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            try {
                $record = parent::handleRecordUpdate($record, $data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                    throw ValidationException::withMessages([
                        'data.slug' => 'This slug is already in use. Please choose another.',
                    ]);
                }

                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'code')) {
                    throw ValidationException::withMessages([
                        'data.code' => 'This code is already in use. Please choose another.',
                    ]);
                }

                throw $e;
            }

            if ($record instanceof Project) {
                $this->syncProjectMedia($record);
            }

            return $record;
        });
    }
}
