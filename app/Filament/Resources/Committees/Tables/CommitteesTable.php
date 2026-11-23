<?php

namespace App\Filament\Resources\Committees\Tables;

use App\Enums\CommitteeType;
use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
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
use Illuminate\Support\Facades\Gate;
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
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (CommitteeType $state): string => $state->label())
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
                        PublicationStatus::Draft => 'gray',
                    })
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
                SelectFilter::make('type')
                    ->label('Committee type')
                    ->options(CommitteeType::options()),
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
                            Gate::authorize('publish', $record);

                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(MakerCheckerGate::class)->assertPublishable($record, $actor);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Publication blocked')
                                    ->body(collect($exception->errors())->flatten()->first())
                                    ->send();

                                return;
                            }

                            // Publishing by an approver IS the approval: record
                            // it, so the published committee is never left
                            // unapproved.
                            if (! $record->isApproved() && $actor->can(Permissions::COMMITTEES_APPROVE)) {
                                $record->forceFill([
                                    'approved_by' => $actor->getKey(),
                                    'approved_at' => now(),
                                ])->save();
                            }

                            self::transition($record, PublicationStatus::Published, 'Committee published');
                        }),
                    Action::make('unpublish')
                        ->label('Return to draft')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Committee $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (Committee $record): void {
                            Gate::authorize('unpublish', $record);

                            self::transition($record, PublicationStatus::Draft, 'Committee returned to draft');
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

    private static function transition(Committee $committee, PublicationStatus $status, string $title): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        $beforeStatus = $committee->publication_status?->value;
        $beforePublishedAt = $committee->published_at;

        $committee->update([
            'publication_status' => $status,
            'published_at' => $status === PublicationStatus::Published ? now() : null,
            'updated_by' => $actor->getKey(),
        ]);

        app(PublicationRecorder::class)->recordStatusChange(
            $committee,
            $beforeStatus,
            $committee->publication_status->value,
            $beforePublishedAt,
            $committee->published_at,
            $actor,
        );

        Notification::make()
            ->success()
            ->title($title)
            ->send();
    }
}
