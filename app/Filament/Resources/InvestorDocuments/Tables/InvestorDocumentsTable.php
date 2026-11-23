<?php

namespace App\Filament\Resources\InvestorDocuments\Tables;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use App\Support\Reviews\MakerCheckerGate;
use App\Support\Reviews\ReviewWorkflowException;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvestorDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('year', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (InvestorDocumentCategory $state): string => $state->label())
                    ->color(fn (InvestorDocumentCategory $state): string => match ($state) {
                        InvestorDocumentCategory::Financials,
                        InvestorDocumentCategory::AnnualReport => 'info',
                        InvestorDocumentCategory::Disclosure,
                        InvestorDocumentCategory::Notice => 'warning',
                        InvestorDocumentCategory::Policy => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('year')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('period_label')
                    ->label('Period')
                    ->placeholder('—'),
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
                        PublicationStatus::Draft => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->placeholder('Not published')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(InvestorDocumentCategory::options()),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    Action::make('approve')
                        ->label('Approve')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Approval records that a user with approval permission has checked this document. The author may approve their own document.')
                        ->visible(fn (InvestorDocument $record): bool => ! $record->trashed() && ! $record->isApproved())
                        ->authorize('approveReview')
                        ->action(function (InvestorDocument $record): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(MakerCheckerGate::class)->approve($record, $actor);
                            } catch (ReviewWorkflowException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Approval blocked')
                                    ->body($exception->getMessage())
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Document approved')
                                ->send();
                        }),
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
                            Gate::authorize('publish', $record);

                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            try {
                                app(MakerCheckerGate::class)->assertPublishable($record, $actor);
                            } catch (ValidationException $exception) {
                                Notification::make()
                                    ->danger()
                                    ->title('Publication blocked')
                                    ->body(collect($exception->errors())->flatten()->first())
                                    ->send();

                                return;
                            }

                            // Publishing by an approver IS the approval: record
                            // it, so the published document is never left
                            // unapproved.
                            if (! $record->isApproved() && $actor->can(Permissions::INVESTOR_DOCUMENTS_APPROVE)) {
                                $record->forceFill([
                                    'approved_by' => $actor->getKey(),
                                    'approved_at' => now(),
                                ])->save();
                            }

                            self::transition($record, PublicationStatus::Published, 'Document published');
                        }),
                    Action::make('unpublish')
                        ->label('Return to draft')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (InvestorDocument $record): bool => $record->isPublished())
                        ->authorize('unpublish')
                        ->action(function (InvestorDocument $record): void {
                            Gate::authorize('unpublish', $record);

                            self::transition($record, PublicationStatus::Draft, 'Document returned to draft');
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

    private static function transition(InvestorDocument $document, PublicationStatus $status, string $title): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        $beforeStatus = $document->publication_status?->value;
        $beforePublishedAt = $document->published_at;

        $document->update([
            'publication_status' => $status,
            'published_at' => $status === PublicationStatus::Published ? now() : null,
            'updated_by' => $actor->getKey(),
        ]);

        app(PublicationRecorder::class)->recordStatusChange(
            $document,
            $beforeStatus,
            $document->publication_status->value,
            $beforePublishedAt,
            $document->published_at,
            $actor,
        );

        Notification::make()
            ->success()
            ->title($title)
            ->send();
    }
}
