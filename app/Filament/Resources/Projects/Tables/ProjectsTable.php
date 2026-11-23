<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Publishing\PublicationRecorder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('project_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state): string => $state->label())
                    ->color(fn (ProjectStatus $state): string => match ($state) {
                        ProjectStatus::Completed => 'success',
                        ProjectStatus::OnHold => 'warning',
                        ProjectStatus::Ongoing => 'info',
                        ProjectStatus::Upcoming => 'gray',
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
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('display_order')
                    ->label('Order')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('published_at')
                    ->label('Publication time')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('creator.name')
                    ->label('Created by')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => ProjectCategory::query()
                        ->ordered()
                        ->pluck('name', 'id')
                        ->all()),
                SelectFilter::make('project_status')
                    ->label('Project status')
                    ->options(ProjectStatus::options()),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::options()),
                TernaryFilter::make('is_featured')
                    ->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Project $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('preview')
                        ->label('Preview')
                        ->icon(Heroicon::OutlinedEye)
                        ->url(fn (Project $record): string => route('admin.projects.preview', $record))
                        ->openUrlInNewTab()
                        ->visible(fn (Project $record): bool => ! $record->trashed())
                        ->authorize('view'),
                    Action::make('view_live')
                        ->label('View live')
                        ->icon(Heroicon::OutlinedGlobeAlt)
                        ->url(fn (Project $record): string => $record->publicUrl())
                        ->openUrlInNewTab()
                        ->visible(fn (Project $record): bool => $record->isPublished())
                        ->authorize('view'),
                    Action::make('publish')
                        ->label(fn (Project $record): string => $record->isScheduled() ? 'Publish now' : 'Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription(fn (Project $record): string => $record->isScheduled()
                            ? 'This project is scheduled. Publishing now ignores the scheduled time and makes it public immediately.'
                            : 'The project will become publicly visible immediately.')
                        ->visible(fn (Project $record): bool => $record->isDraft() || $record->isScheduled())
                        ->authorize('publish')
                        ->action(function (Project $record): void {
                            Gate::authorize('publish', $record);

                            if (blank($record->short_description)) {
                                Notification::make()
                                    ->danger()
                                    ->title('Add a short description before publishing.')
                                    ->body('The short description is shown in listings. Open the project and add one, then publish.')
                                    ->send();

                                return;
                            }

                            $beforeStatus = $record->publication_status->value;
                            $beforePublishedAt = $record->published_at;

                            $record->update([
                                'publication_status' => PublicationStatus::Published,
                                'published_at' => now(),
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
                                ->title('Project published')
                                ->body('The project is now publicly visible.')
                                ->send();
                        }),
                    Action::make('cancel_schedule')
                        ->label('Cancel schedule')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The project will stay private as a draft.')
                        ->visible(fn (Project $record): bool => $record->isScheduled())
                        ->authorize('cancelSchedule')
                        ->action(function (Project $record): void {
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
                                ->body('The project is now a private draft.')
                                ->send();
                        }),
                    Action::make('unpublish')
                        ->label('Return to draft')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Project $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (Project $record): void {
                            Gate::authorize('unpublish', $record);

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
                                ->title('Project returned to draft')
                                ->body('The project is no longer publicly visible.')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Project $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Project $record): bool => ! $record->trashed()),
                ]),
            ]);
    }
}
