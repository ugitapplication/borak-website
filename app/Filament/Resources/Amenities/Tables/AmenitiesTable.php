<?php

namespace App\Filament\Resources\Amenities\Tables;

use App\Filament\Resources\Amenities\Concerns\HandlesAmenityDeletion;
use App\Models\Amenity;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class AmenitiesTable
{
    use HandlesAmenityDeletion;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('display_order')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('customIconMedia'))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Web address')
                    ->searchable()
                    ->toggleable(),
                ViewColumn::make('icon')
                    ->label('Icon')
                    ->view('filament.amenities.tables.icon-column')
                    ->toggleable(),
                TextColumn::make('projects_count')
                    ->label('Projects')
                    ->sortable(),
                TextColumn::make('display_order')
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
                    ->authorize('update'),
                Action::make('toggleActive')
                    ->label(fn (Amenity $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (Amenity $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedEyeSlash
                        : Heroicon::OutlinedEye)
                    ->color(fn (Amenity $record): string => $record->is_active ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->authorize('update')
                    ->action(function (Amenity $record): void {
                        Gate::authorize('update', $record);

                        $record->update(['is_active' => ! $record->is_active]);

                        Notification::make()
                            ->success()
                            ->title($record->is_active ? 'Amenity activated' : 'Amenity deactivated')
                            ->body($record->is_active
                                ? 'The amenity is available for project selection and visible on public pages.'
                                : 'The amenity stays assigned to projects but is hidden on public pages.')
                            ->send();
                    }),
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (Amenity $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete')
                    ->before(static function (DeleteAction $action, Amenity $record): void {
                        self::preventDeletingAReferencedAmenity($action, $record);
                    }),
            ]);
    }
}
