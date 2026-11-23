<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Saving an enquiry edit records who handled it and when.
 *
 * Changing the status away from New stamps the handler; moving it back
 * to New clears the stamp so the enquiry is visibly unhandled again.
 */
class EditEnquiry extends EditRecord
{
    protected static string $resource = EnquiryResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->authorize('view'),
            RestoreAction::make()
                ->authorize('delete')
                ->visible(fn (Enquiry $record): bool => $record->trashed()),
            DeleteAction::make()
                ->authorize('delete')
                ->visible(fn (Enquiry $record): bool => ! $record->trashed()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = Auth::user();

        if ($actor instanceof User && ($data['status'] ?? null) !== 'new') {
            $data['handled_by'] = $actor->getKey();
            $data['handled_at'] = now();
        }

        if (($data['status'] ?? null) === 'new') {
            $data['handled_by'] = null;
            $data['handled_at'] = null;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof Enquiry, 404);

        return parent::handleRecordUpdate($record, $data);
    }
}
