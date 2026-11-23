<?php

namespace App\Filament\Resources\People\Tables;

use App\Enums\LeadershipType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Reviews\ReviewIntegrity;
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
use Illuminate\Support\Facades\Gate;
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
                TextColumn::make('leadership_type')
                    ->label('Group')
                    ->badge()
                    ->formatStateUsing(fn (LeadershipType $state): string => $state->shortLabel())
                    ->color(fn (LeadershipType $state): string => match ($state) {
                        LeadershipType::Board => 'info',
                        LeadershipType::Executive => 'success',
                        LeadershipType::Advisor => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('publication_status')
                    ->label('Publication')
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state): string => $state->label())
                    ->color(fn (PublicationStatus $state): string => match ($state) {
                        PublicationStatus::Published => 'success',
                        PublicationStatus::Scheduled => 'warning',
                        PublicationStatus::Draft => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('display_order')
                    ->label('Order')
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('leadership_type')
                    ->label('Group')
                    ->options(LeadershipType::options()),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::options()),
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
                            Gate::authorize('publish', $record);

                            try {
                                app(ReviewIntegrity::class)->assertPublishable($record, 'data.name');
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Publication blocked')
                                    ->body(collect($exception->errors())->flatten()->first())
                                    ->send();

                                return;
                            }

                            self::transition($record, PublicationStatus::Published, 'Leadership record published');
                        }),
                    Action::make('unpublish')
                        ->label('Return to draft')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Person $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (Person $record): void {
                            Gate::authorize('unpublish', $record);

                            self::transition($record, PublicationStatus::Draft, 'Leadership record returned to draft');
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

    private static function transition(Person $person, PublicationStatus $status, string $title): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        $beforeStatus = $person->publication_status?->value;
        $beforePublishedAt = $person->published_at;

        $person->update([
            'publication_status' => $status,
            'published_at' => $status === PublicationStatus::Published ? now() : null,
            'updated_by' => $actor->getKey(),
        ]);

        app(PublicationRecorder::class)->recordStatusChange(
            $person,
            $beforeStatus,
            $person->publication_status->value,
            $beforePublishedAt,
            $person->published_at,
            $actor,
        );

        Notification::make()
            ->success()
            ->title($title)
            ->send();
    }
}
