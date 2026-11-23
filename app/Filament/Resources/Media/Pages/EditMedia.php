<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\Concerns\DeletesMedia;
use App\Filament\Resources\Media\MediaResource;
use App\Models\User;
use App\Support\Media\MediaInUseException;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EditMedia extends EditRecord
{
    use DeletesMedia;

    protected static string $resource = MediaResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * File replacement and visibility migration are handled by the central
     * storage service before the form's scalar fields are persisted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $replacement = $data['replacement_file'] ?? null;
        unset($data['replacement_file'], $data['file']);

        if ($replacement instanceof UploadedFile) {
            try {
                app(MediaStorageService::class)->replace($this->record, $replacement, $actor);
            } catch (MediaValidationException $e) {
                throw ValidationException::withMessages([
                    'data.replacement_file' => $e->messages,
                ]);
            }
        }

        $requestedVisibility = (string) ($data['visibility'] ?? $this->record->visibility);

        if ($requestedVisibility !== $this->record->visibility) {
            try {
                app(MediaStorageService::class)->setVisibility($this->record, $requestedVisibility);
            } catch (MediaInUseException $e) {
                throw ValidationException::withMessages([
                    'data.visibility' => 'This media is currently used by: '.implode('; ', $e->toArray())
                        .'. Change or remove those references before changing its visibility.',
                ]);
            }
        }

        $data['visibility'] = $requestedVisibility;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            static::mediaDeleteAction(),
        ];
    }
}
