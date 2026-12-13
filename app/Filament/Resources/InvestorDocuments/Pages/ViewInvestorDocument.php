<?php

namespace App\Filament\Resources\InvestorDocuments\Pages;

use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Models\InvestorDocument;
use App\Models\User;
use App\Support\Publishing\PublicationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ViewInvestorDocument extends ViewRecord
{
    protected static string $resource = InvestorDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('The document will appear on the public Investors or Governance page immediately.')
                ->visible(fn (): bool => $this->record instanceof InvestorDocument && $this->record->isDraft())
                ->authorize('publish')
                ->action(function (): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $this->record instanceof InvestorDocument, 403);

                    try {
                        app(PublicationService::class)->publish($this->record, $actor);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Publication blocked')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    $this->refreshFormData(['publication_status', 'published_at', 'approved_by', 'approved_at']);
                }),
            Action::make('publish_changes')
                ->label('Publish changes')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('The pending edits replace the live content immediately. The previous version stays in history.')
                ->visible(fn (): bool => $this->record instanceof InvestorDocument && $this->record->isChanged())
                ->authorize('publish')
                ->action(function (): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $this->record instanceof InvestorDocument, 403);

                    try {
                        app(PublicationService::class)->publishChanges($this->record, $actor);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Publication blocked')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    $this->refreshFormData(['publication_status', 'published_at']);
                }),
            Action::make('unpublish')
                ->label('Unpublish')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('The document will be hidden from the public site.')
                ->visible(fn (): bool => $this->record instanceof InvestorDocument && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $this->record instanceof InvestorDocument, 403);

                    app(PublicationService::class)->unpublish($this->record, $actor);

                    $this->refreshFormData(['publication_status', 'published_at']);
                }),
            EditAction::make()
                ->authorize('update')
                ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
            ActionGroup::make([
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (InvestorDocument $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete')
                    ->visible(fn (InvestorDocument $record): bool => ! $record->trashed()),
            ])
                ->label('More')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }
}
