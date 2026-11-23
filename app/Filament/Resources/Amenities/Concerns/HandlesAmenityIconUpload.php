<?php

namespace App\Filament\Resources\Amenities\Concerns;

use App\Models\Media;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use App\Support\Permissions;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Handles the optional "upload a new icon image" field on the amenity form.
 *
 * The uploaded file never touches Filament's own storage: it is routed
 * through MediaStorageService, exactly like the Media Library and project
 * media, so validation, variants and metadata stay consistent. The created
 * Media record becomes the amenity's custom_icon_media_id and clears the
 * curated icon, so the two can never disagree.
 */
trait HandlesAmenityIconUpload
{
    private ?UploadedFile $amenityIconUpload = null;

    private ?Media $amenityIconMedia = null;

    /**
     * Pull the temporary upload out of the form payload. It is not a column,
     * so it must never reach the model.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function captureIconUpload(array $data): array
    {
        $upload = $data['icon_upload'] ?? null;

        unset($data['icon_upload']);

        if ($upload instanceof UploadedFile) {
            $this->amenityIconUpload = $upload;
        }

        return $data;
    }

    /**
     * Store the upload and point the amenity at the new Media record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function applyIconUpload(array $data, User $actor): array
    {
        if (! $this->amenityIconUpload instanceof UploadedFile) {
            return $data;
        }

        abort_unless($actor->can(Permissions::MEDIA_UPLOAD), 403);

        $name = trim((string) ($data['name'] ?? ''));

        try {
            $media = app(MediaStorageService::class)->store($this->amenityIconUpload, [
                'visibility' => Media::VISIBILITY_PUBLIC,
                'title' => $name !== '' ? $name : null,
                'alt_text' => $name !== '' ? $name : null,
            ], $actor);
        } catch (MediaValidationException $exception) {
            throw ValidationException::withMessages([
                'data.icon_upload' => $exception->messages,
            ]);
        }

        if (! $media->isImage()) {
            app(MediaStorageService::class)->delete($media);

            throw ValidationException::withMessages([
                'data.icon_upload' => 'Upload a JPEG, PNG, WebP or GIF image for the icon.',
            ]);
        }

        $this->amenityIconMedia = $media;

        $data['custom_icon_media_id'] = (int) $media->getKey();
        $data['icon'] = null;

        return $data;
    }

    /**
     * Remove media created by a save that failed after the upload.
     */
    protected function discardIconUpload(): void
    {
        if (! $this->amenityIconMedia instanceof Media) {
            return;
        }

        try {
            app(MediaStorageService::class)->delete($this->amenityIconMedia);
        } catch (Throwable) {
            // Best effort: the original save failure is the one that matters.
        }

        $this->amenityIconMedia = null;
    }
}
