<?php

namespace App\Support\Media;

use App\Models\Media;
use App\Models\MediaReference;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Retention policy for soft-deleted media, plus the read-only assessments
 * `media:prune-trashed` needs to explain its decisions.
 *
 * This deliberately does not own references or orphan management: a media
 * record is only ever "eligible" when the Media Library's own reference rows
 * say nothing points at it. References belonging to soft-deleted or even
 * missing owners are still references and are reported as protection, never
 * removed to make pruning possible.
 *
 * The destructive half lives in MediaStorageService::purgeSoftDeleted(), so
 * every permanent deletion still goes through the single media lifecycle.
 */
final class MediaTrashPruner
{
    public const STATE_ACTIVE = 'active';

    public const STATE_TRASHED = 'trashed';

    public const STATE_ORPHANED = 'orphaned';

    public function __construct(
        private readonly MediaStorageService $storage,
    ) {}

    /**
     * Configured retention window in days. Zero (or a negative value)
     * disables permanent pruning entirely.
     */
    public function retentionDays(): int
    {
        return max(0, (int) config('media.trash_retention_days', 30));
    }

    public function pruningEnabled(): bool
    {
        return $this->retentionDays() > 0;
    }

    /**
     * Records deleted at or before this instant are past retention.
     */
    public function cutoff(): CarbonInterface
    {
        return now()->subDays($this->retentionDays());
    }

    /**
     * Reference state for a batch of trashed records, using a fixed number of
     * queries per owner type instead of one per record.
     *
     * @param  Collection<int, Media>  $media
     * @return array<int, array{references: int, active: int, trashed: int, orphaned: int, descriptions: list<string>}>
     */
    public function referenceSummaries(Collection $media): array
    {
        $mediaIds = $media->modelKeys();

        if ($mediaIds === []) {
            return [];
        }

        $references = MediaReference::query()
            ->whereIn('media_id', $mediaIds)
            ->orderBy('id')
            ->get()
            ->groupBy('media_id');

        $ownerStates = $this->ownerStates($references->flatten(1));

        $summaries = [];

        foreach ($media as $item) {
            $rows = $references->get($item->getKey(), collect());

            $summary = [
                'references' => 0,
                'active' => 0,
                'trashed' => 0,
                'orphaned' => 0,
                'descriptions' => [],
            ];

            foreach ($rows as $reference) {
                $state = $ownerStates[$this->ownerKey(
                    (string) $reference->referenceable_type,
                    (int) $reference->referenceable_id,
                )] ?? self::STATE_ORPHANED;

                $summary['references']++;
                $summary[$state]++;
                $summary['descriptions'][] = $this->describe($reference, $state);
            }

            $summaries[(int) $item->getKey()] = $summary;
        }

        return $summaries;
    }

    /**
     * Whether the stored original and generated variants are still present.
     * Missing files are drift to report, not a reason to keep a trash row.
     *
     * @return array{original_missing: bool, variants_missing: int}
     */
    public function storageSummary(Media $media): array
    {
        $disk = Storage::disk($media->disk);

        $variantsMissing = 0;

        if ($media->hasVariants()) {
            /** @var array<string, mixed> $variants */
            $variants = config('media.variants', []);

            foreach (array_keys($variants) as $variant) {
                if (! $disk->exists($media->variantPath($variant))) {
                    $variantsMissing++;
                }
            }
        }

        return [
            'original_missing' => ! $disk->exists($media->path),
            'variants_missing' => $variantsMissing,
        ];
    }

    /**
     * Permanently remove one eligible record. Returns false when it is no
     * longer eligible (restored, already purged, or re-checked and too new).
     *
     * @throws MediaInUseException when a reference exists at re-check time
     */
    public function prune(Media $media, CarbonInterface $cutoff): bool
    {
        return $this->storage->purgeSoftDeleted($media, $cutoff);
    }

    /**
     * Resolve whether each referenced owner still exists, and whether it is
     * itself in the trash. Unknown/missing owners count as protection.
     *
     * @param  Collection<int, MediaReference>  $references
     * @return array<string, string> keyed by "type:id"
     */
    private function ownerStates(Collection $references): array
    {
        $states = [];

        /** @var Collection<string, Collection<int, MediaReference>> $grouped */
        $grouped = $references->groupBy('referenceable_type');

        foreach ($grouped as $type => $rows) {
            $type = (string) $type;
            $ids = $rows->pluck('referenceable_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($ids === []) {
                continue;
            }

            if (! class_exists($type) || ! is_subclass_of($type, Model::class)) {
                foreach ($ids as $id) {
                    $states[$this->ownerKey($type, $id)] = self::STATE_ORPHANED;
                }

                continue;
            }

            /** @var Model $owner */
            $owner = new $type;
            $keyName = $owner->getKeyName();
            $softDeletes = in_array(
                SoftDeletes::class,
                class_uses_recursive($owner),
                true,
            );

            $query = $owner->newQuery();

            if ($softDeletes) {
                $query->withTrashed();
            }

            $columns = [$keyName];

            if ($softDeletes) {
                $columns[] = $owner->getDeletedAtColumn();
            }

            $found = [];

            foreach ($query->whereIn($keyName, $ids)->get($columns) as $row) {
                $found[(int) $row->getKey()] = $softDeletes
                    && $row->{$owner->getDeletedAtColumn()} !== null
                    ? self::STATE_TRASHED
                    : self::STATE_ACTIVE;
            }

            foreach ($ids as $id) {
                $states[$this->ownerKey($type, $id)] = $found[$id] ?? self::STATE_ORPHANED;
            }
        }

        return $states;
    }

    private function ownerKey(string $type, int $id): string
    {
        return $type.':'.$id;
    }

    private function describe(MediaReference $reference, string $state): string
    {
        $label = class_basename((string) $reference->referenceable_type)
            .' #'.$reference->referenceable_id;

        if ($reference->reference_field !== '') {
            $label .= ' — '.$reference->reference_field;
        }

        return $label.' ('.match ($state) {
            self::STATE_ACTIVE => 'active',
            self::STATE_TRASHED => 'soft-deleted',
            default => 'missing',
        }.')';
    }
}
