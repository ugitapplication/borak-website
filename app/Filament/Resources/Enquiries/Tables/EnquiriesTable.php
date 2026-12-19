<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Enums\EnquiryPurpose;
use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\Actions\ReplyToEnquiryAction;
use App\Models\Enquiry;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('project.name')
                    ->label('Project')
                    ->placeholder('General')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->badge()
                    ->formatStateUsing(fn (EnquiryPurpose $state): string => $state->label()),
                SelectColumn::make('status')
                    ->label('Status')
                    ->options(EnquiryStatus::options())
                    ->sortable()
                    // Inline columns do not check model policies on their
                    // own, so the update permission is enforced here.
                    ->disabled(fn (Enquiry $record): bool => ! Gate::allows('update', $record))
                    ->updateStateUsing(function (Enquiry $record, mixed $state): mixed {
                        $status = EnquiryStatus::fromInput($state, $record->status);

                        $record->changeStatus($status ?? $record->status, Auth::user());

                        return $record->status->value;
                    }),
                IconColumn::make('email_sent_at')
                    ->label('Email sent')
                    ->boolean()
                    ->getStateUsing(fn (Enquiry $record): bool => $record->email_sent_at !== null),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime(timezone: config('publishing.timezone'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(EnquiryStatus::options()),
                SelectFilter::make('purpose')
                    ->label('Purpose')
                    ->options(EnquiryPurpose::options()),
                TrashedFilter::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('change_status')
                        ->label('Change status')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->form([
                            Select::make('status')
                                ->label('Status')
                                ->options(EnquiryStatus::options())
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $actor = Auth::user();
                            abort_unless($actor instanceof User, 403);

                            $status = EnquiryStatus::fromInput($data['status'] ?? null);
                            abort_unless($status instanceof EnquiryStatus, 422);

                            $changed = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! Gate::forUser($actor)->allows('update', $record)) {
                                    $skipped++;

                                    continue;
                                }

                                $record->changeStatus($status, $actor);
                                $changed++;
                            }

                            Notification::make()
                                ->success()
                                ->title('Status updated')
                                ->body(($changed === 1 ? '1 enquiry' : $changed.' enquiries').' marked as '.$status->label().($skipped > 0 ? " ({$skipped} skipped — no permission)." : '.'))
                                ->send();
                        }),
                ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->authorize('view'),
                ReplyToEnquiryAction::make(),
                EditAction::make()
                    ->authorize('update')
                    ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
                ActionGroup::make([
                    DeleteAction::make()
                        ->authorize('delete')
                        ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
                    RestoreAction::make()
                        ->authorize('restore')
                        ->visible(fn (Enquiry $record): bool => $record->trashed()),
                ]),
            ]);
    }
}
