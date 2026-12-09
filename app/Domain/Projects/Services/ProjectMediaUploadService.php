<?php

namespace App\Domain\Projects\Services;

use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use App\Support\Media\MediaStorageService;
use App\Support\Media\MediaValidationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores directly-uploaded project media through the central MediaStorageService
 * and maps the resulting Media records onto project media roles.
 *
 * Nothing is referenced here: the caller merges the returned IDs with its
 * existing Media Library selections and runs ProjectMediaSynchronizer inside
 * the project save transaction. Uploads therefore happen before the project
 * row exists, which is exactly what the Filament Create page needs.
 *
 * Failure behaviour: if any upload is invalid, or if the caller's save later
 * fails, discard() removes every Media record/file created by this operation.
 * Media records are only created here, never for abandoned Livewire temporary
 * uploads (those are pruned by Livewire after 24 hours).
 */
final class ProjectMediaUploadService
{
    /**
     * Form field => project media role.
     *
     * @var array<string, string>
     */
    public const FIELD_ROLES = [
        'cover_uploads' => Project::MEDIA_FIELD_COVER,
        'beat_uploads' => Project::MEDIA_FIELD_BEAT,
        'gallery_uploads' => Project::MEDIA_FIELD_GALLERY,
        'floor_plan_uploads' => Project::MEDIA_FIELD_FLOOR_PLANS,
        'brochure_uploads' => Project::MEDIA_FIELD_BROCHURES,
        'document_uploads' => Project::MEDIA_FIELD_DOCUMENTS,
    ];

    public function __construct(
        private readonly MediaStorageService $storage,
    ) {}

    /**
     * @param  array<string, mixed>  $uploads  form field => TemporaryUploadedFile|list<TemporaryUploadedFile>
     * @return array{ids: array<string, list<int>>, media: list<Media>}
     *
     * @throws ValidationException
     */
    public function store(array $uploads, ?User $actor): array
    {
        /** @var list<Media> $created */
        $created = [];
        /** @var array<string, list<int>> $ids */
        $ids = [];

        try {
            foreach (self::FIELD_ROLES as $field => $role) {
                $files = $this->files($uploads[$field] ?? null);

                if (($role === Project::MEDIA_FIELD_COVER || $role === Project::MEDIA_FIELD_BEAT) && count($files) > 1) {
                    throw ValidationException::withMessages([
                        'data.'.$field => 'Only one '.($role === Project::MEDIA_FIELD_COVER ? 'cover' : 'feature photo').' image can be uploaded.',
                    ]);
                }

                foreach ($files as $file) {
                    try {
                        $media = $this->storage->store($file, [
                            'visibility' => Media::VISIBILITY_PUBLIC,
                        ], $actor);
                    } catch (MediaValidationException $exception) {
                        throw ValidationException::withMessages([
                            'data.'.$field => $exception->messages,
                        ]);
                    }

                    $created[] = $media;

                    if (! $this->matchesRole($role, $media)) {
                        throw ValidationException::withMessages([
                            'data.'.$field => $this->roleMismatchMessage($role),
                        ]);
                    }

                    $ids[$role][] = (int) $media->getKey();
                }
            }
        } catch (Throwable $exception) {
            $this->discard($created);

            throw $exception;
        }

        return ['ids' => $ids, 'media' => $created];
    }

    /**
     * Remove media created by a failed save (and its files). Records are
     * guaranteed unreferenced because the project transaction rolled back.
     * Every failure is swallowed so the original exception is never masked.
     *
     * @param  iterable<Media>  $media
     */
    public function discard(iterable $media): void
    {
        foreach ($media as $item) {
            try {
                $this->storage->delete($item);
            } catch (Throwable) {
                // Best effort cleanup; original exception is rethrown by caller.
            }
        }
    }

    /**
     * @return list<UploadedFile>
     */
    private function files(mixed $value): array
    {
        if ($value instanceof UploadedFile) {
            return [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }

    private function matchesRole(string $role, Media $media): bool
    {
        if ($role === Project::MEDIA_FIELD_BROCHURES || $role === Project::MEDIA_FIELD_DOCUMENTS) {
            return $media->isDocument() && $media->mime_type === 'application/pdf';
        }

        return $media->isImage();
    }

    private function roleMismatchMessage(string $role): string
    {
        return in_array($role, [Project::MEDIA_FIELD_BROCHURES, Project::MEDIA_FIELD_DOCUMENTS], true)
            ? 'Upload a PDF document for this field.'
            : 'Upload a JPEG, PNG, WebP or GIF image for this field.';
    }
}
