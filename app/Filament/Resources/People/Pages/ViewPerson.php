<?php

namespace App\Filament\Resources\People\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ViewPerson extends ViewRecord
{
    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize('update'),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (Person $record): string => $record->publicUrl())
                ->openUrlInNewTab()
                // The public detail page only serves published records,
                // so a draft or scheduled record has no page to preview
                // yet. Pages can preview drafts through a draft-aware
                // admin route; People has no equivalent route.
                ->visible(fn (Person $record): bool => $record->isPublished())
                ->authorize('view'),
            Action::make('history')
                ->label('History & review')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (Person $record): string => PersonResource::getUrl('history', ['record' => $record]))
                ->visible(fn (Person $record): bool => ! $record->trashed())
                ->authorize('view'),
            Action::make('duplicate')
                ->label('Duplicate')
                ->icon(Heroicon::OutlinedSquare2Stack)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('A copy of this record is created as a private draft with a new address. The original record is not changed, and the copy is not published.')
                ->visible(fn (Person $record): bool => ! $record->trashed())
                ->authorize('create')
                ->action(function (Person $record): void {
                    Gate::authorize('create', Person::class);

                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    $copy = $this->duplicateRecord($record, $actor);

                    Notification::make()
                        ->success()
                        ->title('Leadership record duplicated')
                        ->body('The copy "'.$copy->name.'" was created as a draft. Edit it, then submit it for review.')
                        ->send();

                    $this->redirect(PersonResource::getUrl('edit', ['record' => $copy]));
                }),
        ];
    }

    /**
     * Deep-copy a leadership record into a new Draft, mirroring the
     * Pages duplication semantics (PageDuplicator): a new slug, Draft
     * status, no publication date, and no copied history. Team and
     * committee memberships — including their pivot values — and the
     * portrait and message-document references are copied; revisions,
     * reviews and publication events are NOT copied, so the copy
     * starts with a fresh history.
     */
    private function duplicateRecord(Person $record, User $actor): Person
    {
        return DB::transaction(function () use ($record, $actor): Person {
            $copy = Person::query()->create([
                'name' => $record->name.' (Copy)',
                'slug' => $this->uniqueCopySlug($record->slug),
                'position_title' => $record->position_title,
                'representing' => $record->representing,
                'credentials' => $record->credentials,
                'bio' => $record->bio,
                'other_appointments' => $record->other_appointments,
                'quote' => $record->quote,
                'message' => $record->message,
                'message_document_media_id' => $record->message_document_media_id,
                'photo_media_id' => $record->photo_media_id,
                'display_order' => $record->display_order,
                'appointed_on' => $record->appointed_on,
                'publication_status' => PublicationStatus::Draft,
                'published_at' => null,
                'requires_review' => $record->requires_review,
                'approved_by' => null,
                'approved_at' => null,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $copy->groups()->sync(
                $record->groups->mapWithKeys(fn ($group): array => [$group->getKey() => [
                    'designation' => $group->pivot->designation,
                    'display_order' => $group->pivot->display_order,
                    'is_primary' => $group->pivot->is_primary,
                ]])->all(),
            );

            $copy->committees()->sync(
                $record->committees->mapWithKeys(fn ($committee): array => [$committee->getKey() => [
                    'role' => $committee->pivot->role,
                    'display_order' => $committee->pivot->display_order,
                    'started_on' => $committee->pivot->started_on,
                    'ended_on' => $committee->pivot->ended_on,
                ]])->all(),
            );

            return $copy->refresh();
        });
    }

    private function uniqueCopySlug(string $originalSlug): string
    {
        $candidate = $originalSlug.'-copy';
        $suffix = 2;

        while (Person::query()->where('slug', $candidate)->exists()) {
            $candidate = $originalSlug.'-copy-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
