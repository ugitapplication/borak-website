<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\Actions\ReplyToEnquiryAction;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReplyToEnquiryAction::make(),
            Action::make('change_status')
                ->label('Change status')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->authorize('update')
                ->visible(fn (Enquiry $record): bool => ! $record->trashed())
                ->form([
                    Select::make('status')
                        ->label('Status')
                        ->options(EnquiryStatus::options())
                        ->required(),
                ])
                ->fillForm(fn (Enquiry $record): array => ['status' => $record->status->value])
                ->action(function (array $data, Enquiry $record): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User, 403);

                    $status = EnquiryStatus::fromInput($data['status'] ?? null, $record->status);

                    $record->changeStatus($status ?? $record->status, $actor);

                    Notification::make()
                        ->success()
                        ->title('Status updated')
                        ->body('Marked as '.$record->status->label().'.')
                        ->send();
                }),
            EditAction::make()
                ->authorize('update')
                ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
            RestoreAction::make()
                ->authorize('delete')
                ->visible(fn (Enquiry $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
        ];
    }
}
