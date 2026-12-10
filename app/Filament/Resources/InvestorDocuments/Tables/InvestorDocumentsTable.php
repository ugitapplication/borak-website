<?php

namespace App\Filament\Resources\InvestorDocuments\Tables;

use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvestorDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('fiscal_year_start', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->lineClamp(2)
                    ->tooltip(fn (InvestorDocument $record): string => $record->title),
                TextColumn::make('type.name')
                    ->label('Type')
                    ->badge()
                    ->color(fn (InvestorDocument $record): string => match ($record->type?->scope) {
                        InvestorDocumentType::SCOPE_GOVERNANCE => 'success',
                        InvestorDocumentType::SCOPE_INVESTORS => 'info',
                        default => 'gray',
                    })
                    ->placeholder('Uncategorised')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('fiscal_year_start')
                    ->label('Fiscal year')
                    ->formatStateUsing(fn (InvestorDocument $record): ?string => $record->fiscalYearLabel())
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('period_type')
                    ->label('Period')
                    ->formatStateUsing(fn (InvestorDocument $record): ?string => $record->periodDisplay())
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('file')
                    ->label('File')
                    ->state(fn (InvestorDocument $record): ?string => $record->file === null
                        ? null
                        : ($record->file->original_name ?: $record->file->title)
                            .' · '.strtoupper((string) $record->file->extension)
                            .' · '.$record->file->formattedSize())
                    ->description(fn (InvestorDocument $record): ?string => $record->file === null
                        ? null
                        : 'Uploaded '.$record->file->created_at->format('d M Y'))
                    ->placeholder('— No file')
                    ->color(fn (InvestorDocument $record): ?string => $record->file === null ? 'danger' : null)
                    ->url(fn (InvestorDocument $record): ?string => $record->file === null
                        ? null
                        : $record->downloadUrl())
                    ->openUrlInNewTab()
                    ->wrap(),
                IconColumn::make('is_gated')
                    ->label('Sign-in required')
                    ->boolean(),
                TextColumn::make('publication_status')
                    ->label('Publication')
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state): string => $state->label())
                    ->color(fn (PublicationStatus $state): string => match ($state) {
                        PublicationStatus::Published => 'success',
                        PublicationStatus::Scheduled => 'warning',
                        PublicationStatus::Changed => 'warning',
                        PublicationStatus::Draft => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('fiscal_year_start')
                    ->label('Fiscal year')
                    ->options(fn (): array => InvestorDocument::query()
                        ->whereNotNull('fiscal_year_start')
                        ->distinct()
                        ->orderByDesc('fiscal_year_start')
                        ->pluck('fiscal_year_start')
                        ->mapWithKeys(fn (int $start): array => [$start => $start.'–'.($start + 1)])
                        ->all()),
                SelectFilter::make('type_id')
                    ->label('Type')
                    ->options(fn (): array => InvestorDocumentType::query()->ordered()->pluck('name', 'id')->all()),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::filterOptions()),
                SelectFilter::make('has_file')
                    ->label('File attached')
                    ->options([
                        '1' => 'With file',
                        '0' => 'No file',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (($data['value'] ?? null) === '1') {
                            return $query->whereNotNull('media_id');
                        }

                        if (($data['value'] ?? null) === '0') {
                            return $query->whereNull('media_id');
                        }

                        return $query;
                    }),
                TrashedFilter::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The selected documents will be published on the public Investors or Governance page immediately. Records you cannot publish are skipped.')
                        ->action(function (Collection $records): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $published = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('publish', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    if ($record->isChanged()) {
                                        app(PublicationService::class)->publishChanges($record, $actor);
                                    } else {
                                        app(PublicationService::class)->publish($record, $actor);
                                    }

                                    $published++;
                                } catch (ValidationException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification('Published', $published, $skipped);
                        }),
                    BulkAction::make('unpublish')
                        ->label('Unpublish')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The selected documents will be hidden from the public site. Records you cannot unpublish are skipped.')
                        ->action(function (Collection $records): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $unpublished = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('unpublish', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                try {
                                    app(PublicationService::class)->unpublish($record, $actor);

                                    $unpublished++;
                                } catch (ValidationException) {
                                    $skipped++;
                                }
                            }

                            self::sendBulkResultNotification('Unpublished', $unpublished, $skipped);
                        }),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
                Action::make('view_on_site')
                    ->label('View on site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (InvestorDocument $record): ?string => $record->type?->hubRouteName() === null
                        ? null
                        : route($record->type->hubRouteName()))
                    ->openUrlInNewTab()
                    ->visible(fn (InvestorDocument $record): bool => ! $record->trashed() && $record->type?->hubRouteName() !== null),
                ActionGroup::make([
                    // No standalone Approve action: publishing by an
                    // approver IS the approval (PublicationService stamps
                    // it), so a separate Approve step was the same actor,
                    // the same permission and the same stamp.
                    Action::make('request_changes')
                        ->label('Request changes')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The approval is removed. The document returns to draft review and needs a fresh approval before it can be published.')
                        ->visible(fn (InvestorDocument $record): bool => ! $record->trashed() && $record->isApproved() && ! $record->isPublished())
                        ->authorize('requestChanges')
                        ->action(function (InvestorDocument $record): void {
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
                        ->modalDescription('The document will appear on the public Investors or Governance page immediately.')
                        ->visible(fn (InvestorDocument $record): bool => $record->isDraft())
                        ->authorize('publish')
                        ->action(function (InvestorDocument $record): void {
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
                        ->visible(fn (InvestorDocument $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (InvestorDocument $record): void {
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
                    Action::make('unpublish')
                        ->label('Unpublish')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (InvestorDocument $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (InvestorDocument $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            app(PublicationService::class)->unpublish($record, $actor);
                        }),
                    Action::make('duplicate')
                        ->label('Duplicate')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->requiresConfirmation()
                        ->modalDescription('A copy is created as a draft with a new title. The original is unchanged.')
                        ->visible(fn (InvestorDocument $record): bool => ! $record->trashed())
                        ->authorize('create')
                        ->action(function (InvestorDocument $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            /** @var InvestorDocument $copy */
                            $copy = $record->replicate(['published_at', 'approved_by', 'approved_at']);
                            $copy->title = mb_substr($record->title.' (copy)', 0, 200);
                            $copy->publication_status = PublicationStatus::Draft;
                            $copy->created_by = $actor->getKey();
                            $copy->updated_by = $actor->getKey();
                            $copy->save();

                            Notification::make()
                                ->success()
                                ->title('Document duplicated as a draft')
                                ->send();
                        }),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (InvestorDocument $record): bool => $record->trashed()),
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
                ]),
            ]);
    }

    private static function sendBulkResultNotification(string $verb, int $done, int $skipped): void
    {
        if ($done === 0) {
            Notification::make()
                ->danger()
                ->title('Nothing '.strtolower($verb))
                ->body("{$skipped} record(s) skipped — they could not be ".strtolower($verb).'.')
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("{$verb} {$done} ".($done === 1 ? 'document' : 'documents'))
            ->body($skipped > 0 ? "{$skipped} record(s) skipped — they could not be ".strtolower($verb).'.' : null)
            ->send();
    }
}
