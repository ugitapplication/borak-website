<?php

namespace App\Filament\Resources\People\Tables;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\PersonResource;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('display_order')
            ->reorderable('display_order')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                ImageColumn::make('photo')
                    ->label('Photo')
                    ->state(fn (Person $record): ?string => $record->photoUrl('thumb', absolute: true))
                    ->circular()
                    ->imageSize('2.5rem')
                    ->defaultImageUrl(fn (Person $record): string => self::monogramImageUrl($record))
                    ->tooltip(fn (Person $record): ?string => $record->photo === null
                        ? 'No portrait yet — monogram shown'
                        : null),
                TextColumn::make('name')
                    ->searchable(['name', 'slug'])
                    ->sortable()
                    ->wrap(),
                TextColumn::make('position_title')
                    ->label('Position')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('groups.name')
                    ->label('Teams')
                    ->searchable()
                    ->badge()
                    ->color(fn (Person $record): string => $record->groups->contains(fn ($group): bool => (bool) $group->is_board) ? 'info' : 'gray')
                    ->placeholder('No team')
                    ->sortable(false),
                TextColumn::make('publication_status')
                    ->label('Publication')
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state): string => $state->label())
                    ->color(fn (PublicationStatus $state): string => match ($state) {
                        PublicationStatus::Published => 'success',
                        PublicationStatus::Scheduled => 'warning',
                        PublicationStatus::Changed => 'warning',
                        PublicationStatus::Draft => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('display_order')
                    ->label('Order')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('updated_at')
                    ->label('Last edited by')
                    ->formatStateUsing(fn (Person $record): string => ($record->updater?->name ?? 'System').' · '.$record->updated_at?->format('d M, H:i'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('groups')
                    ->label('Team')
                    ->relationship('groups', 'name'),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::filterOptions()),
                TernaryFilter::make('has_photo')
                    ->label('Has photo')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('photo_media_id'),
                        false: fn (Builder $query): Builder => $query->whereNull('photo_media_id'),
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Person $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('publish')
                        ->label('Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The record will appear in the public leadership module immediately.')
                        ->visible(fn (Person $record): bool => $record->isDraft())
                        ->authorize('publish')
                        ->action(function (Person $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(PublicationService::class)->publish($record, $actor);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Publication blocked')
                                    ->body(collect($exception->errors())->flatten()->first())
                                    ->send();
                            }
                        }),
                    Action::make('publish_changes')
                        ->label('Publish changes')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History.')
                        ->visible(fn (Person $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (Person $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(PublicationService::class)->publishChanges($record, $actor);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Publication blocked')
                                    ->body(collect($exception->errors())->flatten()->first())
                                    ->send();
                            }
                        }),
                    Action::make('cancel_schedule')
                        ->label('Cancel schedule')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The person will stay private as a draft.')
                        ->visible(fn (Person $record): bool => $record->isScheduled())
                        ->authorize('cancelSchedule')
                        ->action(function (Person $record): void {
                            Gate::authorize('cancelSchedule', $record);

                            $beforeStatus = $record->publication_status->value;
                            $beforePublishedAt = $record->published_at;

                            $record->update([
                                'publication_status' => PublicationStatus::Draft,
                                'updated_by' => Auth::id(),
                            ]);

                            app(PublicationRecorder::class)->recordStatusChange(
                                $record,
                                $beforeStatus,
                                $record->publication_status->value,
                                $beforePublishedAt,
                                $record->published_at,
                                Auth::user(),
                            );

                            Notification::make()
                                ->success()
                                ->title('Schedule cancelled')
                                ->body('The person is now a private draft.')
                                ->send();
                        }),
                    Action::make('unpublish')
                        ->label('Unpublish')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Person $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (Person $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            app(PublicationService::class)->unpublish($record, $actor);
                        }),
                    Action::make('history')
                        ->label('History & review')
                        ->icon(Heroicon::OutlinedClock)
                        ->url(fn (Person $record): string => PersonResource::getUrl('history', ['record' => $record]))
                        ->visible(fn (Person $record): bool => ! $record->trashed())
                        ->authorize('view'),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Person $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Person $record): bool => ! $record->trashed()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The selected records will appear in the public leadership module immediately. Records you cannot publish are skipped.')
                        ->action(function (Collection $records): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $published = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('publish', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    if ($record->isChanged()) {
                                        app(PublicationService::class)->publishChanges($record, $actor);
                                    } else {
                                        app(PublicationService::class)->publish($record, $actor);
                                    }

                                    $published++;
                                } catch (ValidationException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification(
                                verb: 'Published',
                                done: $published,
                                skipped: $skipped,
                            );
                        }),
                    BulkAction::make('unpublish')
                        ->label('Unpublish')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The selected records will stop appearing in the public leadership module. Records you cannot unpublish are skipped.')
                        ->action(function (Collection $records): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $unpublished = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('unpublish', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    app(PublicationService::class)->unpublish($record, $actor);

                                    $unpublished++;
                                } catch (ValidationException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification(
                                verb: 'Unpublished',
                                done: $unpublished,
                                skipped: $skipped,
                            );
                        }),
                    BulkAction::make('assign_team')
                        ->label('Assign team')
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('The team is added to each selected record. Records already in the team, deleted records, and records you cannot edit are skipped.')
                        ->schema([
                            Select::make('leadership_group_id')
                                ->label('Team')
                                ->options(fn (): array => LeadershipGroup::query()->ordered()->pluck('name', 'id')->all())
                                ->required()
                                ->placeholder('Choose a team'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $group = LeadershipGroup::query()->findOrFail($data['leadership_group_id']);

                            $assigned = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if ($record->trashed() || ! Gate::forUser($actor)->allows('update', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                if ($record->groups->contains($group->getKey())) {
                                    $skipped++;

                                    continue;
                                }

                                $nextOrder = $record->groups->isEmpty()
                                    ? 0
                                    : ((int) $record->groups->max(fn (LeadershipGroup $membership): int => (int) $membership->pivot->display_order)) + 1;

                                $record->groups()->syncWithoutDetaching([
                                    $group->getKey() => [
                                        'designation' => null,
                                        'display_order' => $nextOrder,
                                        'is_primary' => $record->groups->isEmpty(),
                                    ],
                                ]);

                                $assigned++;
                            }

                            if ($assigned === 0) {
                                Notification::make()
                                    ->danger()
                                    ->title('No team assigned')
                                    ->body("{$skipped} record(s) skipped — already in the team, deleted, or you cannot edit them.")
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Team assigned')
                                ->body("{$assigned} record(s) added to {$group->name}.".($skipped > 0 ? " {$skipped} skipped — already in the team, deleted, or you cannot edit them." : ''))
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * The monogram shown when a person has no portrait: the same
     * initials the public person card renders (Person::initials()),
     * drawn as a small brand-blue SVG so the circular photo column
     * always has something to show. Self-contained — no external
     * avatar service.
     */
    private static function monogramImageUrl(Person $person): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80">'
            .'<rect width="80" height="80" fill="#0F298F"/>'
            .'<text x="40" y="42" font-family="sans-serif" font-size="28" font-weight="600" fill="#ffffff" text-anchor="middle" dominant-baseline="middle">'
            .e($person->initials())
            .'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }

    /**
     * One shared result notification for the bulk publish/unpublish
     * actions: how many changed, and how many were skipped — the
     * skipped count is the permission gate made visible.
     */
    private static function sendBulkResultNotification(string $verb, int $done, int $skipped): void
    {
        if ($done === 0) {
            Notification::make()
                ->danger()
                ->title('Nothing '.strtolower($verb))
                ->body("{$skipped} record(s) skipped — they could not be ".strtolower($verb).'.')
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("{$verb} {$done} ".($done === 1 ? 'record' : 'records'))
            ->body($skipped > 0 ? "{$skipped} record(s) skipped — they could not be ".strtolower($verb).'.' : null)
            ->send();
    }
}
