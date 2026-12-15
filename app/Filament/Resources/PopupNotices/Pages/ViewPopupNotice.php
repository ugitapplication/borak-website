<?php

namespace App\Filament\Resources\PopupNotices\Pages;

use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use App\Models\PopupNotice;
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

class ViewPopupNotice extends ViewRecord
{
    protected static string $resource = PopupNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('The notice will pop up on the public site immediately.')
                ->visible(fn (): bool => $this->record instanceof PopupNotice && $this->record->isDraft())
                ->authorize('publish')
                ->action(function (): void {
                    $actor = Auth::user();

                    abort_unless($actor instanceof User && $this->record instanceof PopupNotice, 403);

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
                ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History.')
                ->visible(fn (): bool => $this->record instanceof PopupNotice && $this->record->isChanged())
                ->authorize('publish')
                ->action(function (): void {
                    $actor = Auth::user();

                    abort_unless($actor instanceof User && $this->record instanceof PopupNotice, 403);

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
                ->modalDescription('The notice will stop popping up on the public site.')
                ->visible(fn (): bool => $this->record instanceof PopupNotice && $this->record->isPublished())
                ->authorize('unpublish')
                ->action(function (): void {
                    $actor = Auth::user();

                    abort_unless($actor instanceof User && $this->record instanceof PopupNotice, 403);

                    app(PublicationService::class)->unpublish($this->record, $actor);

                    $this->refreshFormData(['publication_status', 'published_at']);
                }),
            Action::make('preview_popup')
                ->label('Preview popup')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (): string => route('home', ['preview_popup_notice' => $this->record->getKey()]), shouldOpenInNewTab: true),
            EditAction::make()
                ->authorize('update')
                ->visible(fn (PopupNotice $record): bool => ! $record->trashed()),
            ActionGroup::make([
                RestoreAction::make()
                    ->authorize('restore')
                    ->visible(fn (PopupNotice $record): bool => $record->trashed()),
                DeleteAction::make()
                    ->authorize('delete')
                    ->visible(fn (PopupNotice $record): bool => ! $record->trashed()),
            ])
                ->label('More')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }
}
