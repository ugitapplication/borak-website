<?php

namespace App\Support\Media;

use App\Models\Media;
use App\Models\MediaReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Explicit, reliable boundary between media records and the content that
 * references them.
 *
 * References are raw foreign keys onto media IDs — never file paths — so media
 * can be moved, regenerated and re-streamed without touching content. Callers
 * (today: tests and future Page Builder blocks; tomorrow possibly page save
 * hooks) attach/sync/detach reference sets explicitly. No automatic content
 * scanning happens here.
 */
final class MediaReferenceSynchronizer
{
    /**
     * Replace the reference set for one referenceable field with the given
     * media IDs. Idempotent; removed IDs detach, new IDs attach.
     *
     * @param  iterable<int, int|string>  $mediaIds
     */
    public function sync(Model $referenceable, string $field, iterable $mediaIds): void
    {
        $field = $this->normalizeField($field);
        $type = $referenceable->getMorphClass();
        $id = $referenceable->getKey();

        $ids = $this->normalizeIds($mediaIds);

        DB::transaction(function () use ($type, $id, $field, $ids): void {
            $query = MediaReference::query()
                ->where('referenceable_type', $type)
                ->where('referenceable_id', $id)
                ->where('reference_field', $field);

            if ($ids === []) {
                $query->delete();

                return;
            }

            $query->whereNotIn('media_id', $ids)->delete();

            $existing = MediaReference::query()
                ->where('referenceable_type', $type)
                ->where('referenceable_id', $id)
                ->where('reference_field', $field)
                ->pluck('media_id')
                ->all();

            foreach (array_diff($ids, $existing) as $mediaId) {
                MediaReference::query()->firstOrCreate([
                    'media_id' => $mediaId,
                    'referenceable_type' => $type,
                    'referenceable_id' => $id,
                    'reference_field' => $field,
                ]);
            }
        });
    }

    /**
     * @param  iterable<int, int|string>  $mediaIds
     */
    public function attach(Model $referenceable, string $field, iterable $mediaIds): void
    {
        $field = $this->normalizeField($field);
        $type = $referenceable->getMorphClass();
        $id = $referenceable->getKey();

        foreach ($this->normalizeIds($mediaIds) as $mediaId) {
            MediaReference::query()->firstOrCreate([
                'media_id' => $mediaId,
                'referenceable_type' => $type,
                'referenceable_id' => $id,
                'reference_field' => $field,
            ]);
        }
    }

    /**
     * @param  iterable<int, int|string>  $mediaIds
     */
    public function detach(Model $referenceable, string $field, iterable $mediaIds): void
    {
        $ids = $this->normalizeIds($mediaIds);

        if ($ids === []) {
            return;
        }

        MediaReference::query()
            ->where('referenceable_type', $referenceable->getMorphClass())
            ->where('referenceable_id', $referenceable->getKey())
            ->where('reference_field', $this->normalizeField($field))
            ->whereIn('media_id', $ids)
            ->delete();
    }

    /**
     * Remove every reference pointing at the given referenceable.
     */
    public function detachAll(Model $referenceable): void
    {
        MediaReference::query()
            ->where('referenceable_type', $referenceable->getMorphClass())
            ->where('referenceable_id', $referenceable->getKey())
            ->delete();
    }

    /**
     * @return Collection<int, int>
     */
    public function mediaIdsFor(Model $referenceable, ?string $field = null): Collection
    {
        $query = MediaReference::query()
            ->where('referenceable_type', $referenceable->getMorphClass())
            ->where('referenceable_id', $referenceable->getKey());

        if ($field !== null) {
            $query->where('reference_field', $this->normalizeField($field));
        }

        return $query->pluck('media_id')->map(fn (mixed $id): int => (int) $id);
    }

    public function hasReferences(Media $media): bool
    {
        return $media->references()->exists();
    }

    /**
     * Human-readable descriptions of everything referencing the media.
     *
     * @return Collection<int, string>
     */
    public function referencedBy(Media $media): Collection
    {
        return $media->references()
            ->get()
            ->map(fn (MediaReference $ref): string => $this->describe($ref));
    }

    private function describe(MediaReference $reference): string
    {
        $label = $reference->referenceable_type.' #'.$reference->referenceable_id;

        $referenceable = $reference->referenceable;

        if ($referenceable !== null && isset($referenceable->title)) {
            $label .= ' ('.$referenceable->title.')';
        }

        if ($reference->reference_field !== '') {
            $label .= ' — '.$reference->reference_field;
        }

        return $label;
    }

    /**
     * @param  iterable<int, int|string>  $mediaIds
     * @return array<int, int>
     */
    private function normalizeIds(iterable $mediaIds): array
    {
        $ids = [];

        foreach ($mediaIds as $id) {
            if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
                continue;
            }

            $ids[] = (int) $id;
        }

        return array_values(array_unique(array_filter($ids, fn (int $id): bool => $id > 0)));
    }

    private function normalizeField(string $field): string
    {
        return mb_substr(trim($field), 0, 255);
    }
}
