<?php

namespace App\Filament\Projects\MediaPicker\Components;

use App\Models\Media;
use App\Models\Project;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * Visual media picker for a single project media role.
 *
 * Replaces the old TableSelect / Repeater pickers with thumbnail cards,
 * drag-and-drop ordering, a lightbox, and a visual Media Library selection
 * modal. The form state contract is unchanged:
 *
 *   cover       => ?string media id
 *   beat        => ?string media id
 *   gallery     => list<array{media_id: string}>
 *   floor_plans => list<array{media_id: string}>
 *   brochures   => list<string>
 *   documents   => list<string>
 *
 * so PreparesProjectData, ProjectMediaUploadService and
 * ProjectMediaSynchronizer keep working untouched. All eligibility rules
 * (public, correct category, PDF for documents) are re-applied server-side
 * here, mirroring the synchronizer: the client never supplies URLs, only
 * media IDs that are re-resolved against the database.
 */
final class ProjectMediaPickerField extends Field
{
    /**
     * Role => presentation metadata.
     *
     * @var array<string, array{kind: string, shape: string, upload_field: string, library_label: string, empty: string, hint: string}>
     */
    private const ROLE_CONFIG = [
        Project::MEDIA_FIELD_COVER => [
            'kind' => 'image',
            'shape' => 'single',
            'upload_field' => 'cover_uploads',
            'library_label' => 'Choose from Media Library',
            'empty' => 'No cover image yet. Upload one above, or choose an existing public image.',
            'hint' => 'Landscape, at least 1920 px wide (16:9 or wider). Cropped to fill the full-width hero — keep the subject centred. A newly uploaded cover replaces the selected image.',
        ],
        Project::MEDIA_FIELD_BEAT => [
            'kind' => 'image',
            'shape' => 'single',
            'upload_field' => 'beat_uploads',
            'library_label' => 'Choose from Media Library',
            'empty' => 'No feature photo yet. Upload one above, or choose an existing public image.',
            'hint' => '16:9, at least 1600 px wide. Shown full-width, cropped to 16:9, only when a caption is set below.',
        ],
        Project::MEDIA_FIELD_GALLERY => [
            'kind' => 'image',
            'shape' => 'rows',
            'upload_field' => 'gallery_uploads',
            'library_label' => 'Add images from Media Library',
            'empty' => 'No gallery images yet. Upload some above, or add existing public images.',
            'hint' => 'Landscape, at least 1200 px wide. Shown cropped — 4:3 on phones, about 16:9 on desktop. Drag cards to reorder. New uploads are appended after these images.',
        ],
        Project::MEDIA_FIELD_FLOOR_PLANS => [
            'kind' => 'mixed',
            'shape' => 'rows',
            'upload_field' => 'floor_plan_uploads',
            'library_label' => 'Add floor plans from Media Library',
            'empty' => 'No floor plans yet. Upload some above, or add existing public images or PDF documents.',
            'hint' => 'Images: at least 1200 px on the long edge, shown fully (never cropped) in a 4:3 frame. A PDF opens from the Floor Plans button. Drag cards to reorder.',
        ],
        Project::MEDIA_FIELD_BROCHURES => [
            'kind' => 'document',
            'shape' => 'ids',
            'upload_field' => 'brochure_uploads',
            'library_label' => 'Add brochures from Media Library',
            'empty' => 'No brochures yet. Upload PDFs above, or add existing public documents.',
            'hint' => 'Only public PDF documents can be attached.',
        ],
        Project::MEDIA_FIELD_DOCUMENTS => [
            'kind' => 'document',
            'shape' => 'ids',
            'upload_field' => 'document_uploads',
            'library_label' => 'Add documents from Media Library',
            'empty' => 'No documents yet. Upload PDFs above, or add existing public documents.',
            'hint' => 'Only public PDF documents can be attached.',
        ],
    ];

    protected string $view = 'filament.projects.media.picker-field';

    private string $role;

    public static function make(?string $role = null): static
    {
        if ($role === null || ! isset(self::ROLE_CONFIG[$role])) {
            throw new \InvalidArgumentException('A supported project media role must be passed to [make()].');
        }

        $instance = parent::make($role);
        $instance->role = $role;

        return $instance;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getKind(): string
    {
        return self::ROLE_CONFIG[$this->role]['kind'];
    }

    /**
     * "single" (cover), "rows" (ordered gallery / floor plans) or "ids" (documents).
     */
    public function getShape(): string
    {
        return self::ROLE_CONFIG[$this->role]['shape'];
    }

    public function isMultiple(): bool
    {
        return $this->getShape() !== 'single';
    }

    public function getUploadField(): string
    {
        return self::ROLE_CONFIG[$this->role]['upload_field'];
    }

    public function getLibraryLabel(): string
    {
        return self::ROLE_CONFIG[$this->role]['library_label'];
    }

    public function getEmptyText(): string
    {
        return self::ROLE_CONFIG[$this->role]['empty'];
    }

    public function getHint(): string
    {
        return self::ROLE_CONFIG[$this->role]['hint'];
    }

    /**
     * The selected media IDs, in form order, as positive integers.
     *
     * @return list<int>
     */
    public function selectedIds(): array
    {
        $state = $this->getRawState();

        if ($this->getShape() === 'single') {
            $state = $state === null || $state === '' ? [] : [$state];
        }

        $ids = [];

        foreach (Arr::wrap($state) as $value) {
            if (is_array($value)) {
                $value = $value['media_id'] ?? null;
            }

            if (is_int($value)) {
                $ids[] = $value;

                continue;
            }

            if (is_string($value) && preg_match('/^[1-9][0-9]*$/', trim($value)) === 1) {
                $ids[] = (int) trim($value);
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Server-rendered cards for the current selection, in form order.
     * IDs that no longer resolve to a live public Media row render as
     * "missing" cards so stale state is visible and removable.
     *
     * @return list<array<string, mixed>>
     */
    public function cards(): array
    {
        $ids = $this->selectedIds();

        if ($ids === []) {
            return [];
        }

        $media = Media::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $resolver = app(MediaUrlResolver::class);
        $cards = [];

        foreach ($ids as $id) {
            $item = $media->get($id);

            if (! $item instanceof Media) {
                $cards[] = [
                    'id' => (string) $id,
                    'missing' => true,
                    'is_document' => false,
                    'title' => 'Media #'.$id,
                    'message' => 'This media is no longer available. Remove it from the project.',
                    'thumb' => null,
                    'original' => null,
                    'url' => null,
                    'dimensions' => null,
                    'size' => null,
                    'extension' => null,
                ];

                continue;
            }

            $cards[] = [
                'id' => (string) $item->getKey(),
                'missing' => false,
                'is_document' => ! $item->isImage(),
                'title' => $item->title ?: $item->original_name,
                'thumb' => $item->isImage() ? $resolver->absoluteUrl($item, 'thumb') : null,
                'original' => $item->isImage() ? $resolver->absoluteUrl($item) : null,
                'url' => route('media.file', $item),
                'dimensions' => ($item->width && $item->height) ? $item->width.' × '.$item->height : null,
                'size' => $item->formattedSize(),
                'extension' => Str::upper((string) $item->extension),
            ];
        }

        return $cards;
    }

    /**
     * Visual page of the Media Library eligible for this role.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int, existing: list<int>}
     */
    #[Exposed]
    #[Renderless]
    public function searchMediaLibrary(string $query = '', int $page = 1): array
    {
        $this->authorizeLibraryAccess();

        $page = max(1, $page);
        $perPage = 24;

        $base = $this->libraryQuery();

        $trimmed = trim($query);

        if ($trimmed !== '') {
            $base = $base->where(function ($q) use ($trimmed): void {
                $q->where('title', 'like', "%{$trimmed}%")
                    ->orWhere('original_name', 'like', "%{$trimmed}%")
                    ->orWhere('alt_text', 'like', "%{$trimmed}%");
            });
        }

        $total = (clone $base)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        $items = (clone $base)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (Media $media): array => $this->libraryItem($media))
            ->all();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => $lastPage,
            'existing' => $this->selectedIds(),
        ];
    }

    /**
     * Appends eligible Media Library items to this role's selection.
     * Ineligible IDs (wrong kind, private, missing or deleted) are dropped
     * and reported; already-selected IDs are ignored.
     *
     * @param  list<int|string>  $ids
     */
    #[Exposed]
    public function addMediaLibraryItems(array $ids): void
    {
        $this->authorizeLibraryAccess();

        $requested = $this->normalizeIds($ids);

        if ($requested === []) {
            return;
        }

        $eligible = $this->libraryQuery()
            ->whereIn('id', $requested)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $rejected = count($requested) - count($eligible);

        if ($eligible === []) {
            Notification::make()
                ->title('No items were added')
                ->body('Only public '.$this->eligibleLabel().' from the Media Library can be attached to this project.')
                ->warning()
                ->send();

            return;
        }

        $existing = $this->selectedIds();

        if (! $this->isMultiple()) {
            $this->rawState((string) $eligible[0]);
            $this->partiallyRender();

            return;
        }

        $merged = array_values(array_unique(array_merge($existing, $eligible)));

        $this->writeListState($merged);
        $this->partiallyRender();

        if ($rejected > 0) {
            Notification::make()
                ->title($rejected.' item'.($rejected === 1 ? '' : 's').' not added')
                ->body('Only public '.$this->eligibleLabel().' can be attached to this project.')
                ->warning()
                ->send();
        }
    }

    /**
     * Detaches one item from this role. The central Media record and its
     * files are never touched here — detaching a shared project reference
     * must not delete library content.
     */
    #[Exposed]
    public function removeMediaItem(int|string $mediaId): void
    {
        $this->authorizeLibraryAccess();

        $id = (int) $mediaId;
        $existing = $this->selectedIds();

        if (! in_array($id, $existing, true)) {
            return;
        }

        $remaining = array_values(array_filter($existing, static fn (int $value): bool => $value !== $id));

        if (! $this->isMultiple()) {
            $this->rawState($remaining === [] ? null : (string) $remaining[0]);
            $this->partiallyRender();

            return;
        }

        $this->writeListState($remaining);
        $this->partiallyRender();
    }

    /**
     * Persists a drag-and-drop order. Only a permutation of the current
     * selection is accepted, so a crafted payload can never inject or drop
     * references server-side.
     *
     * @param  list<int|string>  $orderedIds
     */
    #[Exposed]
    public function reorderMediaItems(array $orderedIds): void
    {
        $this->authorizeLibraryAccess();

        if (! $this->isMultiple() || $this->getShape() !== 'rows') {
            return;
        }

        $existing = $this->selectedIds();
        $ordered = $this->normalizeIds($orderedIds);

        sort($existing);
        $sortedOrdered = $ordered;
        sort($sortedOrdered);

        if ($sortedOrdered !== $existing) {
            Notification::make()
                ->title('Selection changed')
                ->body('Refresh the page and reorder the current selection.')
                ->danger()
                ->send();

            return;
        }

        $this->writeListState($ordered);
        $this->partiallyRender();
    }

    /**
     * @return list<int>
     */
    private function normalizeIds(array $ids): array
    {
        $normalized = [];

        foreach ($ids as $id) {
            if (is_int($id)) {
                $normalized[] = $id;

                continue;
            }

            if (is_string($id) && preg_match('/^[1-9][0-9]*$/', trim($id)) === 1) {
                $normalized[] = (int) trim($id);
            }
        }

        return array_values(array_unique($normalized));
    }

    private function writeListState(array $ids): void
    {
        $this->rawState($this->getShape() === 'rows'
            ? array_map(static fn (int $id): array => ['media_id' => (string) $id], $ids)
            : array_map(static fn (int $id): string => (string) $id, $ids));
    }

    /**
     * The only records this role may ever attach. The same constraint is
     * re-applied by ProjectMediaSynchronizer on save.
     *
     * @return Builder<Media>
     */
    private function libraryQuery(): Builder
    {
        $query = Media::query()
            ->where('visibility', Media::VISIBILITY_PUBLIC);

        if ($this->getKind() === 'image') {
            return $query->where('category', Media::CATEGORY_IMAGE);
        }

        if ($this->getKind() === 'mixed') {
            return $query->where(function (Builder $query): void {
                $query->where('category', Media::CATEGORY_IMAGE)
                    ->orWhere(function (Builder $query): void {
                        $query->where('category', Media::CATEGORY_DOCUMENT)
                            ->where('mime_type', 'application/pdf');
                    });
            });
        }

        return $query->where('category', Media::CATEGORY_DOCUMENT)
            ->where('mime_type', 'application/pdf');
    }

    private function eligibleLabel(): string
    {
        return match ($this->getKind()) {
            'image' => 'images',
            'mixed' => 'images or PDF documents',
            default => 'PDF documents',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function libraryItem(Media $media): array
    {
        $resolver = app(MediaUrlResolver::class);

        return [
            'id' => (string) $media->getKey(),
            'title' => $media->title ?: $media->original_name,
            'kind' => $media->category,
            'thumb' => $media->isImage() ? $resolver->absoluteUrl($media, 'thumb') : null,
            'original' => $media->isImage() ? $resolver->absoluteUrl($media) : route('media.file', $media),
            'dimensions' => ($media->width && $media->height) ? $media->width.' × '.$media->height : null,
            'size' => $media->formattedSize(),
            'extension' => Str::upper((string) $media->extension),
        ];
    }

    private function authorizeLibraryAccess(): void
    {
        abort_unless(auth()->user()?->can(Permissions::MEDIA_VIEW), 403);
    }
}
