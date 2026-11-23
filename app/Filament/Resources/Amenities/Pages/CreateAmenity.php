<?php

namespace App\Filament\Resources\Amenities\Pages;

use App\Filament\Resources\Amenities\AmenityResource;
use App\Filament\Resources\Amenities\Concerns\HandlesAmenityIconUpload;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class CreateAmenity extends CreateRecord
{
    use HandlesAmenityIconUpload;

    protected static string $resource = AmenityResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->captureIconUpload($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $data = $this->applyIconUpload($data, $actor);

        try {
            return parent::handleRecordCreation($data);
        } catch (Throwable $exception) {
            $this->discardIconUpload();

            throw $exception;
        }
    }
}
