<?php

namespace App\Filament\Resources\InvestorDocumentTypes\Tables;

use App\Filament\Resources\InvestorDocumentTypes\Concerns\HandlesTypeDeletion;
use App\Models\InvestorDocumentType;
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

class InvestorDocumentTypesTable
{
    use HandlesTypeDeletion;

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
                TextColumn::make('scope')
                    ->label('Area')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => InvestorDocumentType::scopeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        InvestorDocumentType::SCOPE_INVESTORS => 'info',
                        InvestorDocumentType::SCOPE_GOVERNANCE => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('hub')
                    ->label('Public page')
                    ->formatStateUsing(fn (?string $state): string => $state === null
                        ? 'Not listed'
                        : (InvestorDocumentType::hubOptions()[$state] ?? $state))
                    ->placeholder('Not listed')
                    ->toggleable(),
                TextColumn::make('documents_count')
                    ->label('Documents')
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
                SelectFilter::make('scope')
                    ->label('Area')
                    ->options(InvestorDocumentType::scopeOptions()),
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
                    ->visible(fn (InvestorDocumentType $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (InvestorDocumentType $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                        ->icon(fn (InvestorDocumentType $record): Heroicon => $record->is_active
                            ? Heroicon::OutlinedEyeSlash
                            : Heroicon::OutlinedEye)
                        ->color(fn (InvestorDocumentType $record): string => $record->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->visible(fn (InvestorDocumentType $record): bool => ! $record->trashed())
                        ->authorize('update')
                        ->action(function (InvestorDocumentType $record): void {
                            Gate::authorize('update', $record);

                            $record->update(['is_active' => ! $record->is_active]);

                            Notification::make()
                                ->success()
                                ->title($record->is_active ? 'Type activated' : 'Type deactivated')
                                ->body($record->is_active
                                    ? 'The type can now be selected for documents.'
                                    : 'The type is no longer selectable for new documents. Existing documents stay visible.')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (InvestorDocumentType $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (InvestorDocumentType $record): bool => ! $record->trashed())
                        ->before(static function (DeleteAction $action, InvestorDocumentType $record): void {
                            self::preventDeletingAReferencedType($action, $record);
                        }),
                ]),
            ]);
    }
}
