<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use Filament\Actions\Action;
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
            ->defaultSort('display_order')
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
                    ->color(fn (PublicationStatus $state): string => $state === PublicationStatus::Published ? 'success' : 'gray')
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
                    ->label('Published')
                    ->dateTime()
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
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedRocketLaunch)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Project $record): bool => $record->isDraft())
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

                        $record->update([
                            'publication_status' => PublicationStatus::Published,
                            'updated_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Project published')
                            ->body('The project is now publicly visible.')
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

                        $record->update([
                            'publication_status' => PublicationStatus::Draft,
                            'updated_by' => Auth::id(),
                        ]);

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
            ]);
    }
}
