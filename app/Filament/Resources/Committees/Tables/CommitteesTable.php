<?php

namespace App\Filament\Resources\Committees\Tables;

use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewWorkflowException;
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

class CommitteesTable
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
                TextColumn::make('type.name')
                    ->label('Type')
                    ->badge()
                    ->placeholder('No type')
                    ->sortable(),
                TextColumn::make('chair.name')
                    ->label('Chair')
                    ->placeholder('—'),
                TextColumn::make('members_count')
                    ->label('Members')
                    ->sortable(),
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
                SelectFilter::make('committee_type_id')
                    ->label('Committee type')
                    ->relationship('type', 'name'),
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
                    ->visible(fn (Committee $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('approve')
                        ->label('Approve')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Approval records that a user with approval permission has checked this committee. The author may approve their own committee.')
                        ->visible(fn (Committee $record): bool => ! $record->trashed() && ! $record->isApproved())
                        ->authorize('approveReview')
                        ->action(function (Committee $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(MakerCheckerGate::class)->approve($record, $actor);
                            } catch (ReviewWorkflowException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Approval blocked')
                                    ->body($exception->getMessage())
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Committee approved')
                                ->send();
                        }),
                    Action::make('request_changes')
                        ->label('Request changes')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The approval is removed. The committee returns to draft review and needs a fresh approval before it can be published.')
                        ->visible(fn (Committee $record): bool => ! $record->trashed() && $record->isApproved() && ! $record->isPublished())
                        ->authorize('requestChanges')
                        ->action(function (Committee $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $record->forceFill([
                                'approved_by' => null,
                                'approved_at' => null,
                                'updated_by' => $actor->getKey(),
                            ])->save();

                            Notification::make()
                                ->success()
                                ->title('Approval removed — changes requested')
                                ->send();
                        }),
                    Action::make('publish')
                        ->label('Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The committee will appear on the public Governance page immediately.')
                        ->visible(fn (Committee $record): bool => $record->isDraft())
                        ->authorize('publish')
                        ->action(function (Committee $record): void {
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
                        ->visible(fn (Committee $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (Committee $record): void {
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
                        ->visible(fn (Committee $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (Committee $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            app(PublicationService::class)->unpublish($record, $actor);
                        }),
                    Action::make('duplicate')
                        ->label('Duplicate')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->requiresConfirmation()
                        ->modalDescription('A copy is created as a draft with a new name and web address. Members are copied. The original is unchanged.')
                        ->visible(fn (Committee $record): bool => ! $record->trashed())
                        ->authorize('create')
                        ->action(function (Committee $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            /** @var Committee $copy */
                            $copy = $record->replicate(['slug', 'published_at', 'approved_by', 'approved_at']);
                            $copy->name = mb_substr($record->name.' (copy)', 0, 150);
                            $copy->slug = null;
                            $copy->publication_status = PublicationStatus::Draft;
                            $copy->created_by = $actor->getKey();
                            $copy->updated_by = $actor->getKey();
                            $copy->save();

                            $copy->members()->sync(
                                $record->members->mapWithKeys(fn ($member) => [
                                    $member->getKey() => [
                                        'role' => $member->pivot->role ?? 'member',
                                        'display_order' => $member->pivot->display_order ?? 0,
                                    ],
                                ])->all(),
                            );

                            Notification::make()
                                ->success()
                                ->title('Committee duplicated as a draft')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Committee $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Committee $record): bool => ! $record->trashed()),
                ]),
            ]);
    }
}
