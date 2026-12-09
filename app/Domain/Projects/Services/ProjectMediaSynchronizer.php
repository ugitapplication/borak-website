<?php

namespace App\Domain\Projects\Services;

use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Support\Media\MediaReferenceSynchronizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Synchronizes the media references of a Project across its seven roles.
 *
 * Roles:
 *  - cover        | public image | single
 *  - beat         | public image | single
 *  - gallery      | public images | ordered
 *  - floor_plans  | public images or PDFs | ordered
 *  - description  | public images embedded in the rich text (extracted, validated the same way)
 *  - brochures    | public PDFs  | unordered
 *  - documents    | public PDFs  | unordered
 *
 * Every ID is re-resolved against the database before any reference record is
 * touched: missing, soft-deleted, private, wrong-category or wrong-MIME media
 * reject the entire save. Validation runs first; mutation runs inside one
 * database transaction, so a failed save never leaves the project pointing at
 * partially updated media.
 *
 * Attach/detach reuses MediaReferenceSynchronizer::sync — it is the single
 * source of truth for reference identity (the unique constraint). Its one
 * missing feature, sort_order persistence, is applied here afterwards in the
 * same transaction. Other models' references are never touched: every query
 * is scoped to this project's morph class, id, and the seven role fields.
 */
final class ProjectMediaSynchronizer
{
    /**
     * @param  array{
     *     cover?: int|string|list<int|string>|null,
     *     beat?: int|string|list<int|string>|null,
     *     gallery?: list<int|string>,
     *     floor_plans?: list<int|string>,
     *     description?: list<int|string>,
     *     brochures?: list<int|string>,
     *     documents?: list<int|string>,
     * }  $roles
     *
     * @throws ValidationException when any selected media is invalid
     */
    public function sync(Project $project, array $roles): void
    {
        $normalized = $this->normalize($roles);

        DB::transaction(function () use ($project, $normalized): void {
            $this->validate($normalized);

            $this->mutate($project, $normalized);
        });
    }

    /**
     * @param  array{
     *     cover: list<int>,
     *     beat: list<int>,
     *     gallery: list<int>,
     *     floor_plans: list<int>,
     *     description: list<int>,
     *     brochures: list<int>,
     *     documents: list<int>,
     * }  $roles
     * @return array<int, int>
     */
    private function imageIds(array $roles): array
    {
        return array_values(array_unique(array_merge(
            $roles['cover'],
            $roles['beat'],
            $roles['gallery'],
            $roles['floor_plans'],
            $roles['description'],
        )));
    }

    /**
     * @param  array{
     *     cover: list<int>,
     *     gallery: list<int>,
     *     floor_plans: list<int>,
     *     description: list<int>,
     *     brochures: list<int>,
     *     documents: list<int>,
     * }  $roles
     * @return array<int, int>
     */
    private function documentIds(array $roles): array
    {
        return array_values(array_unique(array_merge(
            $roles['floor_plans'],
            $roles['brochures'],
            $roles['documents'],
        )));
    }

    /**
     * Normalize raw form state into lists of positive integer media IDs.
     *
     * @param  array<string, mixed>  $roles
     * @return array{cover: list<int>, beat: list<int>, gallery: list<int>, floor_plans: list<int>, description: list<int>, brochures: list<int>, documents: list<int>}
     *
     * @throws ValidationException for malformed input
     */
    private function normalize(array $roles): array
    {
        $errors = [];

        $single = function (string $field) use ($roles, &$errors): array {
            $value = $roles[$field] ?? null;

            if ($value === null || $value === '') {
                return [];
            }

            $candidates = is_array($value) ? array_values($value) : [$value];

            if (count($candidates) > 1) {
                $errors['data.'.$field] = 'Only one '.$field.' may be selected.';

                return [];
            }

            return $this->idList($field, $candidates, $errors);
        };

        $list = function (string $field) use ($roles, &$errors): array {
            $value = $roles[$field] ?? [];

            if ($value === null || $value === '') {
                return [];
            }

            if (! is_array($value)) {
                $errors['data.'.$field] = 'Please select media from the Media Library.';

                return [];
            }

            return $this->idList($field, $value, $errors);
        };

        $normalized = [
            'cover' => $single('cover'),
            'beat' => $single('beat'),
            'gallery' => $list('gallery'),
            'floor_plans' => $list('floor_plans'),
            'description' => $list('description'),
            'brochures' => $list('brochures'),
            'documents' => $list('documents'),
        ];

        foreach (['gallery', 'floor_plans', 'brochures', 'documents', 'description'] as $field) {
            if (count($normalized[$field]) !== count(array_unique($normalized[$field]))) {
                $errors['data.'.$field] = 'Each media item may only be selected once.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    /**
     * @param  list<mixed>  $values
     * @param  array<string, string>  $errors
     * @return list<int>
     */
    private function idList(string $field, array $values, array &$errors): array
    {
        $ids = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                // Repeater rows ({ media_id: '...' }) collapse to their value.
                $value = $value['media_id'] ?? null;
            }

            if (is_int($value)) {
                $ids[] = $value;

                continue;
            }

            if (! is_string($value) || preg_match('/^[1-9][0-9]*$/', trim($value)) !== 1) {
                $errors['data.'.$field] = 'Media selection is invalid. Please select the media again.';

                continue;
            }

            $ids[] = (int) trim($value);
        }

        return $ids;
    }

    /**
     * Re-resolve every selected ID against live database rows.
     *
     * @param  array{cover: list<int>, beat: list<int>, gallery: list<int>, floor_plans: list<int>, description: list<int>, brochures: list<int>, documents: list<int>}  $roles
     *
     * @throws ValidationException when any media is missing, deleted, private,
     *                             or of the wrong type
     */
    private function validate(array $roles): void
    {
        $errors = [];

        $imageIds = $this->imageIds($roles);
        $documentIds = $this->documentIds($roles);

        $images = $imageIds === []
            ? []
            : Media::query()
                ->whereIn('id', $imageIds)
                ->where('category', Media::CATEGORY_IMAGE)
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->lockForUpdate()
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

        $documents = $documentIds === []
            ? []
            : Media::query()
                ->whereIn('id', $documentIds)
                ->where('category', Media::CATEGORY_DOCUMENT)
                ->where('mime_type', 'application/pdf')
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->lockForUpdate()
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

        $this->assertAllResolved($roles, ['cover', 'beat', 'gallery', 'description'], $images, $errors, 'The selected image is missing, deleted, private, or not an image.');
        $this->assertAllResolved($roles, ['floor_plans'], array_values(array_unique(array_merge($images, $documents))), $errors, 'The selected floor plan is missing, deleted, private, or not an image or PDF.');
        $this->assertAllResolved($roles, ['brochures', 'documents'], $documents, $errors, 'The selected document is missing, deleted, private, not a PDF, or not a document.');

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array{cover: list<int>, beat: list<int>, gallery: list<int>, floor_plans: list<int>, description: list<int>, brochures: list<int>, documents: list<int>}  $roles
     * @param  array<int, int>  $allowed
     * @param  array<string, string>  $errors
     */
    private function assertAllResolved(
        array $roles,
        array $fields,
        array $allowed,
        array &$errors,
        string $message,
    ): void {
        foreach ($fields as $field) {
            foreach ($roles[$field] as $id) {
                if (! in_array($id, $allowed, true)) {
                    $errors['data.'.$field] = $message;

                    continue 2;
                }
            }
        }
    }

    /**
     * @param  array{cover: list<int>, beat: list<int>, gallery: list<int>, floor_plans: list<int>, description: list<int>, brochures: list<int>, documents: list<int>}  $roles
     */
    private function mutate(Project $project, array $roles): void
    {
        $orderedFields = [Project::MEDIA_FIELD_GALLERY, Project::MEDIA_FIELD_FLOOR_PLANS];

        foreach (Project::mediaFields() as $field) {
            $ids = $roles[$field];

            app(MediaReferenceSynchronizer::class)->sync($project, $field, $ids);

            $this->applySortOrder($project, $field, $ids, in_array($field, $orderedFields, true));
        }
    }

    /**
     * @param  list<int>  $ids
     */
    private function applySortOrder(Project $project, string $field, array $ids, bool $ordered): void
    {
        if (! $ordered) {
            MediaReference::query()
                ->where('referenceable_type', $project->getMorphClass())
                ->where('referenceable_id', $project->getKey())
                ->where('reference_field', $field)
                ->update(['sort_order' => 0]);

            return;
        }

        foreach (array_values($ids) as $position => $mediaId) {
            MediaReference::query()
                ->where('referenceable_type', $project->getMorphClass())
                ->where('referenceable_id', $project->getKey())
                ->where('reference_field', $field)
                ->where('media_id', $mediaId)
                ->update(['sort_order' => $position]);
        }
    }
}
