<?php

namespace App\Filament\Resources\ProjectCategories\Tables;

use App\Filament\Resources\ProjectCategories\Concerns\HandlesCategoryDeletion;
use App\Models\ProjectCategory;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class ProjectCategoriesTable
{
    use HandlesCategoryDeletion;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Web address')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('projects_count')
                    ->label('Projects')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('sort_order')
                    ->label('Display order')
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (ProjectCategory $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (ProjectCategory $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                        ->icon(fn (ProjectCategory $record): Heroicon => $record->is_active
                            ? Heroicon::OutlinedEyeSlash
                            : Heroicon::OutlinedEye)
                        ->color(fn (ProjectCategory $record): string => $record->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->visible(fn (ProjectCategory $record): bool => ! $record->trashed())
                        ->authorize('update')
                        ->action(function (ProjectCategory $record): void {
                            Gate::authorize('update', $record);

                            $record->update(['is_active' => ! $record->is_active]);

                            Notification::make()
                                ->success()
                                ->title($record->is_active ? 'Category activated' : 'Category deactivated')
                                ->body($record->is_active
                                    ? 'The category can now be selected for projects.'
                                    : 'The category is no longer selectable for projects. Existing projects stay visible.')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (ProjectCategory $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (ProjectCategory $record): bool => ! $record->trashed())
                        ->before(static function (DeleteAction $action, ProjectCategory $record): void {
                            self::preventDeletingAReferencedCategory($action, $record);
                        }),
                ]),
            ]);
    }
}
