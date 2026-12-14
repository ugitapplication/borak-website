<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\User;
use App\Support\Pages\PageDuplicator;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewStatusResolver;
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
                TextColumn::make('system_page')
                    ->label('System page')
                    ->badge()
                    ->state(fn (Page $record): ?string => Page::isReservedSlug($record->slug) ? 'System' : null)
                    ->icon(fn (Page $record): ?Heroicon => Page::isReservedSlug($record->slug) ? Heroicon::OutlinedLockClosed : null)
                    ->color('gray')
                    ->placeholder('')
                    ->tooltip('Part of the site’s legal pages: the web address is fixed, but the content can still be edited.')
                    ->toggleable(),
                TextColumn::make('slug')
                    ->label('Web address')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PageStatus $state): string => $state->label())
                    ->color(fn (PageStatus $state): string => match ($state) {
                        PageStatus::Published => 'success',
                        PageStatus::Scheduled => 'warning',
                        PageStatus::Changed => 'warning',
                        PageStatus::Draft => 'gray',
                        default => 'gray',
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
                    ->label('Last edited')
                    ->formatStateUsing(fn (Page $record): string => ($record->updater?->name ?? 'System').' · '.$record->updated_at?->format('d M, H:i'))
                    ->sortable(),
            ])
            ->filters([
                Filter::make('awaiting_review')
                    ->label('Waiting for review')
                    ->query(fn (Builder $query): Builder => $query->whereIn('id', self::awaitingReviewIds())),
                SelectFilter::make('status')
                    ->options(PageStatus::filterOptions()),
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
                    ->label('Page details')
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
                                ->body('The copy "'.$copy->title.'" was created as a draft. Edit it, then submit it for review.')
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
                        ->visible(fn (Page $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (Page $record): void {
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
                        ->visible(fn (Page $record): bool => $record->isPublished() && ! $record->isHomepage())
                        ->authorize('unpublish')
                        ->action(function (Page $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            app(PublicationService::class)->unpublish($record, $actor);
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

    /**
     * Ids of the pages the sidebar badge counts (audit §4.5): the same
     * definition as WorkQueueStatsWidget::awaitingReviewCount() — a Draft
     * with a pending submission, or a Draft or Changed page whose
     * approval no longer matches the content — as ids, so the
     * "Waiting for review" filter and the badge link show exactly the
     * pages the badge counts.
     *
     * @return array<int, int>
     */
    public static function awaitingReviewIds(): array
    {
        $morph = (new Page)->getMorphClass();

        $pendingIds = ContentReview::query()
            ->where('reviewable_type', $morph)
            ->where('decision', ReviewDecision::Submitted)
            ->whereIn('id', function ($query) use ($morph): void {
                $query->selectRaw('max(id)')
                    ->from('content_reviews')
                    ->where('reviewable_type', $morph)
                    ->groupBy('reviewable_id');
            })
            ->pluck('reviewable_id')
            ->all();

        $ids = Page::query()
            ->where('status', PageStatus::Draft)
            ->whereIn('id', $pendingIds)
            ->pluck('id')
            ->all();

        $approvedIds = ContentReview::query()
            ->where('reviewable_type', $morph)
            ->where('decision', ReviewDecision::Approved)
            ->distinct()
            ->pluck('reviewable_id')
            ->all();

        if ($approvedIds !== []) {
            foreach (Page::query()->whereIn('status', [PageStatus::Draft, PageStatus::Changed])->whereIn('id', $approvedIds)->get() as $record) {
                $summary = app(ReviewStatusResolver::class)->forRecord($record);

                if (($summary['status'] ?? null) === ReviewStatusResolver::APPROVED && ! ($summary['current'] ?? true)) {
                    $ids[] = $record->getKey();
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
