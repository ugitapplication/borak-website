<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PageStatus $state): string => $state->label())
                    ->color(fn (PageStatus $state): string => $state === PageStatus::Published ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('template')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime()
                    ->placeholder('Not published')
                    ->sortable(),
                TextColumn::make('creator.name')
                    ->label('Created by')
                    ->placeholder('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PageStatus::options()),
                Filter::make('published_at')
                    ->label('Publication date')
                    ->schema([
                        DatePicker::make('published_from')
                            ->label('Published from'),
                        DatePicker::make('published_until')
                            ->label('Published until'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['published_from'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('published_at', '>=', $date),
                        )
                        ->when(
                            $data['published_until'] ?? null,
                            fn (Builder $query, string $date): Builder => $query->whereDate('published_at', '<=', $date),
                        )),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update'),
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedRocketLaunch)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Page $record): bool => $record->isDraft())
                    ->authorize('publish')
                    ->action(function (Page $record): void {
                        Gate::authorize('publish', $record);

                        $record->update([
                            'status' => PageStatus::Published,
                            'updated_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Page published')
                            ->body('The page is now publicly accessible.')
                            ->send();
                    }),
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Page $record): bool => $record->isPublished())
                    ->authorize('unpublish')
                    ->action(function (Page $record): void {
                        Gate::authorize('unpublish', $record);

                        $record->update([
                            'status' => PageStatus::Draft,
                            'updated_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Page unpublished')
                            ->body('The page is now hidden from public visitors.')
                            ->send();
                    }),
                Action::make('preview')
                    ->label('Preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Page $record): string => route('admin.pages.preview', $record))
                    ->openUrlInNewTab()
                    ->authorize('view'),
                Action::make('view_live')
                    ->label('View live')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url(fn (Page $record): string => url('/'.$record->slug))
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->isPublished())
                    ->authorize('view'),
                DeleteAction::make()
                    ->authorize('delete'),
            ]);
    }
}
