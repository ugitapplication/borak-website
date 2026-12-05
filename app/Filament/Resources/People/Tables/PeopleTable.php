<?php

namespace App\Filament\Resources\People\Tables;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('display_order')
            ->reorderable('display_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('position_title')
                    ->label('Position')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('groups.name')
                    ->label('Teams')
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
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('groups')
                    ->label('Team')
                    ->relationship('groups', 'name'),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::filterOptions()),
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
            ]);
    }
}
