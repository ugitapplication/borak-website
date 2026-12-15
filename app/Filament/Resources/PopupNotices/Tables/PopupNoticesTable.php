<?php

namespace App\Filament\Resources\PopupNotices\Tables;

use App\Enums\PopupNoticeContentType;
use App\Enums\PopupNoticeShowOn;
use App\Enums\PublicationStatus;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Publishing\PublicationService;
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

class PopupNoticesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('content_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (PopupNoticeContentType $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('show_on')
                    ->label('Show on')
                    ->formatStateUsing(fn (PopupNoticeShowOn $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Show from')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Show until')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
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
                SelectFilter::make('content_type')
                    ->label('Type')
                    ->options(PopupNoticeContentType::options()),
                SelectFilter::make('show_on')
                    ->label('Show on')
                    ->options(PopupNoticeShowOn::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('toggleActive')
                    ->label(fn (PopupNotice $record): string => $record->is_active ? 'Disable' : 'Enable')
                    ->icon(fn (PopupNotice $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedEyeSlash
                        : Heroicon::OutlinedEye)
                    ->color(fn (PopupNotice $record): string => $record->is_active ? 'warning' : 'success')
                    ->requiresConfirmation()
                    // The switch applies immediately — it is the
                    // off-switch for a live notice, not a content edit,
                    // so it never waits for Publish changes.
                    ->visible(fn (PopupNotice $record): bool => ! $record->trashed())
                    ->authorize('update')
                    ->action(function (PopupNotice $record): void {
                        Gate::authorize('update', $record);

                        $record->update(['is_active' => ! $record->is_active]);

                        Notification::make()
                            ->success()
                            ->title($record->is_active ? 'Popup active' : 'Popup hidden')
                            ->body($record->is_active ? 'The notice will pop up again.' : 'The notice stops popping up immediately.')
                            ->send();
                    }),
                Action::make('publish')
                    ->label('Publish')
                    ->icon(Heroicon::OutlinedRocketLaunch)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('The notice will pop up on the public site immediately.')
                    ->visible(fn (PopupNotice $record): bool => $record->isDraft() && ! $record->trashed())
                    ->authorize('publish')
                    ->action(function (PopupNotice $record): void {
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
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('The notice will stop popping up on the public site.')
                    ->visible(fn (PopupNotice $record): bool => $record->isPublished() && ! $record->trashed())
                    ->authorize('unpublish')
                    ->action(function (PopupNotice $record): void {
                        $actor = Auth::user();

                        abort_unless($actor instanceof User, 403);

                        app(PublicationService::class)->unpublish($record, $actor);
                    }),
                ActionGroup::make([
                    Action::make('preview_popup')
                        ->label('Preview popup')
                        ->icon(Heroicon::OutlinedEye)
                        ->url(fn (PopupNotice $record): string => route('home', ['preview_popup_notice' => $record->getKey()]), shouldOpenInNewTab: true)
                        ->visible(fn (PopupNotice $record): bool => ! $record->trashed()),
                    Action::make('publish_changes')
                        ->label('Publish changes')
                        ->icon(Heroicon::OutlinedRocketLaunch)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('The pending edits will replace the live content immediately. The previous version stays in History.')
                        ->visible(fn (PopupNotice $record): bool => $record->isChanged())
                        ->authorize('publish')
                        ->action(function (PopupNotice $record): void {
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
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }
}
