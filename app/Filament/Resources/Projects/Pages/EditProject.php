<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Domain\Projects\Services\ProjectMediaUploadService;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\Projects\Concerns\PreparesProjectData;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\User;
use App\Support\Publishing\PublicationSchedule;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use Filament\Actions\Action;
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
use PDOException;
use Throwable;

class EditProject extends EditRecord
{
    use HandlesPendingEdits;
    use PreparesProjectData;

    protected static string $resource = ProjectResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            $this->publishChangesAction(),
            Action::make('publish')
                ->label(fn (): string => $this->record instanceof Project && $this->record->isScheduled() ? 'Publish now' : 'Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(fn (): string => ($this->record instanceof Project && $this->record->isScheduled()
                    ? 'This project is scheduled. Publishing now ignores the scheduled time and makes it public immediately.'
                    : 'The project will become publicly visible immediately.').' Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Project && ($this->record->isDraft() || $this->record->isScheduled()))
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
                ->modalDescription('The project will no longer be publicly visible. Unsaved changes will be saved first.')
                ->visible(fn (): bool => $this->record instanceof Project && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    app(PublicationService::class)->unpublish($this->getRecord(), $actor);

                    $this->fillForm();
                }),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (): string => ProjectResource::getUrl('history', ['record' => $this->record]))
                ->visible(fn (): bool => $this->record instanceof Project && ! $this->record->trashed())
                ->authorize('view'),
            ViewAction::make()
                ->authorize('view'),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (): string => route('admin.projects.preview', $this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record instanceof Project && ! $this->record->trashed())
                ->authorize('view'),
            Action::make('view_live')
                ->label('View live')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->url(fn (): string => $this->record->publicUrl())
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record instanceof Project && $this->record->isPublished())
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

        $data = $this->fillMediaSelections($data, $record);

        $data = $this->fillProgressData($this->fillAmenitySelections($data, $record), $record);

        if ($record->publication_status === PublicationStatus::Scheduled) {
            $data['scheduled_for'] = PublicationSchedule::toLocalString($record->published_at);
        }

        // A Changed project reopens with its pending edits, not the live
        // content, so the editor keeps working on what they last saved.
        // Construction progress always shows the live values.
        $data = PendingChanges::formDataFor($record, $data);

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

        [$slug, $projectStatus, $publicationStatus] = $this->normalizeSlugAndStatuses($data);

        $data['slug'] = $slug;
        $data['project_status'] = $projectStatus->value;
        $data['publication_status'] = $publicationStatus->value;
        $data['updated_by'] = $actor->getKey();

        $data = $this->normalizePublication($data, $this->record);

        $data = $this->extractMediaSelections($data);
        $data = $this->extractAmenitySelections($data);
        $data = $this->extractProgressData($data);
        $data = $this->normalizeProjectInformation($data);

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
     * Direct uploads are discarded if the update fails.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $uploads = $this->storeProjectMediaUploads($actor);

        $beforeStatus = $record instanceof Project ? $record->publication_status->value : null;
        $beforePublishedAt = $record instanceof Project ? $record->published_at : null;

        try {
            return DB::transaction(function () use ($record, $data, $actor, $beforeStatus, $beforePublishedAt): Model {
                // A live project keeps its public content: the edits are
                // held as pending changes and the live row is never
                // touched. Construction progress is operational, so it
                // still applies live.
                if ($record instanceof Project && $this->isPendingSave($record, $data)) {
                    $this->syncProjectProgress($record, $actor);

                    return $this->savePendingEdits($record, $data, $actor, $beforeStatus, $beforePublishedAt, [
                        'media' => $this->projectMediaSelections,
                        'amenities' => $this->projectAmenitySelections,
                    ]);
                }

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
                    $this->syncProjectAmenities($record);
                    $this->syncProjectProgress($record, $actor);

                    app(ContentRevisionRecorder::class)->record($record, $actor, null, ContentRevision::ORIGIN_SAVE);

                    $willBeExposed = $record->publication_status === PublicationStatus::Published
                        || $record->publication_status === PublicationStatus::Scheduled;
                    $wasExposed = in_array($beforeStatus, [PublicationStatus::Published->value, PublicationStatus::Scheduled->value], true);

                    // The approval gate runs only when this save newly
                    // exposes the record (draft → published/scheduled). An
                    // edit to a record that is already live saves normally:
                    // the new revision is recorded and the approval turns
                    // stale until it is approved again, but the editor is
                    // never blocked from saving their work. Gating every
                    // edit on the approved fingerprint made a published
                    // record uneditable.
                    if ($willBeExposed && ! $wasExposed) {
                        app(ReviewIntegrity::class)->assertPublishable($record, 'data.content');
                    }

                    $this->recordPublicationEvent($record, $beforeStatus, $beforePublishedAt, $actor);
                }

                return $record;
            });
        } catch (Throwable $exception) {
            app(ProjectMediaUploadService::class)->discard($uploads['media']);

            throw $exception;
        }
    }
}
