<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Pages\PageDuplicator;
use App\Support\Publishing\PublicationRecorder;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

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
                TextColumn::make('homepage')
                    ->label('Homepage')
                    ->badge()
                    ->state(fn (Page $record): ?string => $record->isHomepage() ? 'Homepage' : null)
                    ->color('warning')
                    ->placeholder('')
                    ->tooltip(fn (Page $record): ?string => $record->isHomepage()
                        ? 'Served at the site root. It cannot be deleted or moved from its slug.'
                        : null)
                    ->toggleable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PageStatus $state): string => $state->label())
                    ->color(fn (PageStatus $state): string => match ($state) {
                        PageStatus::Published => 'success',
                        PageStatus::Scheduled => 'warning',
                        PageStatus::Draft => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('template')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')
                    ->label(fn (): string => 'Publication time')
                    ->dateTime(timezone: config('publishing.timezone'))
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
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Page $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('duplicate')
                        ->label('Duplicate')
                        ->icon(Heroicon::OutlinedSquare2Stack)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('A copy of this page is created as a private draft with a new address. The original page is not changed, and the copy is not published.')
                        ->authorize('create')
                        ->action(function (Page $record): void {
                            Gate::authorize('create', Page::class);

                            $copy = app(PageDuplicator::class)->duplicate($record, Auth::user());

                            Notification::make()
                                ->success()
                                ->title('Page duplicated')
                                ->body('The copy "'.$copy->title.'" was created as a draft. Edit it in the visual editor, then submit it for review.')
                                ->send();
                        }),
                    Action::make('publish')
                        ->label(fn (Page $record): string => $record->isScheduled() ? 'Publish now' : 'Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription(fn (Page $record): string => $record->isScheduled()
                            ? 'This page is scheduled. Publishing now ignores the scheduled time and makes it public immediately.'
                            : 'The page will become publicly accessible immediately.')
                        ->visible(fn (Page $record): bool => $record->isDraft() || $record->isScheduled())
                        ->authorize('publish')
                        ->action(function (Page $record): void {
                            Gate::authorize('publish', $record);

                            // Draft saves are lenient, so a blocks page may hold
                            // incomplete blocks — but nothing may go public until
                            // every enabled block is complete.
                            if ($record->content_type === Page::CONTENT_TYPE_BLOCKS) {
                                try {
                                    app(PageDocumentValidator::class)->assertBlocksPublishable(
                                        $record->blocks()->get()->map(static fn ($block): array => [
                                            'block_type' => (string) $block->block_type,
                                            'config' => is_array($block->config) ? $block->config : [],
                                            'is_enabled' => (bool) $block->is_enabled,
                                        ])->all(),
                                    );
                                } catch (ValidationException $exception) {
                                    Notification::make()
                                        ->danger()
                                        ->title('Publication blocked')
                                        ->body(collect($exception->errors())->flatten()->first())
                                        ->send();

                                    return;
                                }
                            }

                            $beforeStatus = $record->status->value;
                            $beforePublishedAt = $record->published_at;

                            $record->update([
                                'status' => PageStatus::Published,
                                'published_at' => now(),
                                'updated_by' => Auth::id(),
                            ]);

                            app(PublicationRecorder::class)->recordStatusChange(
                                $record,
                                $beforeStatus,
                                $record->status->value,
                                $beforePublishedAt,
                                $record->published_at,
                                Auth::user(),
                            );

                            Notification::make()
                                ->success()
                                ->title('Page published')
                                ->body('The page is now publicly accessible.')
                                ->send();
                        }),
                    Action::make('cancel_schedule')
                        ->label('Cancel schedule')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The page will stay private as a draft.')
                        ->visible(fn (Page $record): bool => $record->isScheduled())
                        ->authorize('cancelSchedule')
                        ->action(function (Page $record): void {
                            Gate::authorize('cancelSchedule', $record);

                            $beforeStatus = $record->status->value;
                            $beforePublishedAt = $record->published_at;

                            $record->update([
                                'status' => PageStatus::Draft,
                                'updated_by' => Auth::id(),
                            ]);

                            app(PublicationRecorder::class)->recordStatusChange(
                                $record,
                                $beforeStatus,
                                $record->status->value,
                                $beforePublishedAt,
                                $record->published_at,
                                Auth::user(),
                            );

                            Notification::make()
                                ->success()
                                ->title('Schedule cancelled')
                                ->body('The page is now a private draft.')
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

                            $beforeStatus = $record->status->value;
                            $beforePublishedAt = $record->published_at;

                            $record->update([
                                'status' => PageStatus::Draft,
                                'updated_by' => Auth::id(),
                            ]);

                            app(PublicationRecorder::class)->recordStatusChange(
                                $record,
                                $beforeStatus,
                                $record->status->value,
                                $beforePublishedAt,
                                $record->published_at,
                                Auth::user(),
                            );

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
                        ->url(fn (Page $record): string => $record->publicUrl())
                        ->openUrlInNewTab()
                        ->visible(fn (Page $record): bool => $record->isPublished())
                        ->authorize('view'),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Page $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Page $record): bool => ! $record->trashed())
                        ->hidden(fn (Page $record): bool => $record->isHomepage()),
                ]),
            ]);
    }
}
