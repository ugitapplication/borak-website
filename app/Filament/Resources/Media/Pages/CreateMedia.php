<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * Route the uploaded file through the central media storage service —
     * never through Filament's own file storage.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $file = $data['file'] ?? null;

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'file' => 'Choose a file to upload.',
            ]);
        }

        try {
            return app(MediaStorageService::class)->store($file, [
                'title' => $data['title'] ?? null,
                'alt_text' => $data['alt_text'] ?? null,
                'description' => $data['description'] ?? null,
                'visibility' => (string) ($data['visibility'] ?? Media::VISIBILITY_PRIVATE),
            ], $actor);
        } catch (MediaValidationException $e) {
            throw ValidationException::withMessages([
                'file' => $e->messages,
            ]);
        }
    }
}
