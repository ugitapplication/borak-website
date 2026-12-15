<?php

namespace App\Filament\Resources\Navigation\Tables;

use App\Filament\Resources\Navigation\Concerns\HandlesNavigationItemDeletion;
use App\Models\NavigationItem;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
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

class NavigationItemsTable
{
    use HandlesNavigationItemDeletion;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->paginated(false)
            ->reorderable('sort_order')
            ->authorizeReorder(fn (): bool => Auth::user()?->can(Permissions::NAVIGATION_UPDATE) ?? false)
            ->columns([
                TextColumn::make('label')
                    ->description(fn (NavigationItem $record): string => $record->parent?->label
                        ? 'Child of '.$record->parent->label
                        : 'Top level')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('location')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => NavigationItem::locations()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === NavigationItem::LOCATION_HEADER ? 'info' : 'gray'),
                TextColumn::make('destination')
                    ->label('Links to')
                    ->state(fn (NavigationItem $record): string => $record->page?->title ?? $record->fileLabel() ?? (string) $record->url)
                    ->limit(48)
                    ->tooltip(fn (NavigationItem $record): string => $record->page?->title ?? $record->fileLabel() ?? (string) $record->url)
                    ->wrap(),
                TextColumn::make('target')
                    ->label('Target')
                    ->formatStateUsing(fn (string $state): string => NavigationItem::targets()[$state] ?? $state)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('location')
                    ->options(NavigationItem::locations()),
                TernaryFilter::make('is_active')
                    ->label('Active'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update'),
                Action::make('toggleActive')
                    ->label(fn (NavigationItem $record): string => $record->is_active ? 'Disable' : 'Enable')
                    ->icon(fn (NavigationItem $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedEyeSlash
                        : Heroicon::OutlinedEye)
                    ->color(fn (NavigationItem $record): string => $record->is_active ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->authorize('update')
                    ->action(function (NavigationItem $record): void {
                        Gate::authorize('update', $record);

                        $record->update(['is_active' => ! $record->is_active]);

                        Notification::make()
                            ->success()
                            ->title($record->is_active ? 'Menu item enabled' : 'Menu item disabled')
                            ->send();
                    }),
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (NavigationItem $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete')
                    ->before(static function (DeleteAction $action, NavigationItem $record): void {
                        self::preventDeletingNavigationItemWithChildren($action, $record);
                    }),
            ]);
    }
}
