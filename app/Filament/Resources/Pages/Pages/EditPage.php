<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Concerns\PreparesPageData;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\User;
use App\Support\Publishing\PublicationSchedule;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDOException;

class EditPage extends EditRecord
{
    use PreparesPageData;

    protected static string $resource = PageResource::class;

    /**
     * Show the stored UTC publication time as a wall-clock time in the
     * configured publication timezone.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);

        if ($this->record instanceof Page && $this->record->status === PageStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($this->record->published_at);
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

        [$slug, $status] = $this->normalizeSlugAndStatus($data);

        $data['slug'] = $slug;
        $data['status'] = $status->value;
        $data['updated_by'] = $actor->getKey();

        $data = $this->normalizePublication($data, $this->record);

        $candidate = $this->record->replicate();
        $candidate->fill($data);

        $this->guardStatusTransition($actor, $candidate, $this->record);

        return $data;
    }

    /**
     * Update the Page and its content references atomically.
     *
     * Filament's panel does not enable database transactions by default
     * (`databaseTransactions()` is false), so the boundary is opened here.
     * A validation or synchronization failure rolls the content update back.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $beforeStatus = $record instanceof Page ? $record->status->value : null;
        $beforePublishedAt = $record instanceof Page ? $record->published_at : null;

        return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Model {
            try {
                $record = parent::handleRecordUpdate($record, $data);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'slug')) {
                    throw ValidationException::withMessages([
                        'data.slug' => 'This slug is already in use. Please choose another.',
                    ]);
                }

                throw $e;
            }

            if ($record instanceof Page) {
                $this->syncPageMediaReferences($record);

                $this->recordPublicationEvent($record, $beforeStatus, $beforePublishedAt, $actor);
            }

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->authorize('view'),
            DeleteAction::make()
                ->authorize('delete'),
        ];
    }
}
