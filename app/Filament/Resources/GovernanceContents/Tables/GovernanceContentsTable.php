<?php

namespace App\Filament\Resources\GovernanceContents\Tables;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\GovernanceContent;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class GovernanceContentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('page')
            ->columns([
                TextColumn::make('page')
                    ->label('Page')
                    ->description('Page text visitors read')
                    ->formatStateUsing(fn (GovernanceContentPage $state): string => $state->label())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document.title')
                    ->label('Document')
                    ->description('Downloadable document: managed in Documents')
                    ->state(fn (GovernanceContent $record): string => $record->document?->title ?? 'No document attached')
                    ->wrap(),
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
                TextColumn::make('approver.name')
                    ->label('Approved by')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(PublicationStatus::filterOptions()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('view_documents')
                    ->label('View documents')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (GovernanceContent $record): string => self::documentsUrl($record)),
                ActionGroup::make([
                    Action::make('publish_changes')
                        ->label('Publish changes')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History.')
                        ->visible(fn (GovernanceContent $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (GovernanceContent $record): void {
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
                ]),
                RestoreAction::make(),
            ]);
    }

    private static function documentsUrl(GovernanceContent $record): string
    {
        $typeId = $record->document?->type_id;

        if ($typeId === null) {
            return InvestorDocumentResource::getUrl('index');
        }

        return InvestorDocumentResource::getUrl('index', [
            'filters' => ['type_id' => ['value' => $typeId]],
        ]);
    }
}
