<?php

namespace App\Filament\Blocks\Components;

use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * Visual image picker for a block: the Media Library as a visual thumbnail
 * grid with search, format filter chips and a drag-and-drop upload zone,
 * plus an image-URL tab. The picker stores the media ID and shows the
 * chosen image as a thumbnail with its file name, type, size and
 * dimensions — never a bare file name. Uploads and URLs go through the
 * media upload endpoints, so the same validation and SSRF guards
 * apply; the Library tab lists public images only, and the upload zone
 * and URL tab are hidden without the media.upload permission. A freshly
 * uploaded image appears at the top of the grid and is selected right
 * away, ready for "Use this image".
 *
 * Files mode (->files()) turns the same picker into a file picker: the
 * grid lists public images and PDFs, documents render as a PDF tile
 * instead of a thumbnail, and uploads accept PDFs as well as images.
 * Image mode is untouched unless the mode is opted into.
 */
final class MediaPickerField extends Field
{
    protected string $view = 'filament.blocks.media-picker-field';

    protected bool $filesMode = false;

    public function files(bool $files = true): static
    {
        $this->filesMode = $files;

        return $this;
    }

    public function isFilesMode(): bool
    {
        return $this->filesMode;
    }

    /**
     * @return array{id: string, title: string, thumb: string|null, url: string, meta: string}|null
     */
    public function selectedCard(): ?array
    {
        $id = $this->selectedId();

        if ($id === null) {
            return null;
        }

        $media = $this->eligibleQuery()->whereKey($id)->first();

        if (! $media instanceof Media) {
            return null;
        }

        return $this->card($media);
    }

    public function canUpload(): bool
    {
        return auth()->user()?->can(Permissions::MEDIA_UPLOAD) ?? false;
    }

    public function uploadUrl(): string
    {
        $url = route('media.upload');

        return $this->filesMode ? $url.'?accept=files' : $url;
    }

    public function fromUrlEndpoint(): string
    {
        $url = route('media.from-url');

        return $this->filesMode ? $url.'?accept=files' : $url;
    }

    #[Exposed]
    public function selectMedia(int|string $mediaId): void
    {
        $this->authorizeLibraryAccess();

        $id = $this->normalizeId($mediaId);

        $media = $id === null ? null : $this->eligibleQuery()->whereKey($id)->first();

        if (! $media instanceof Media) {
            Notification::make()
                ->title($this->filesMode ? 'That file cannot be used' : 'That image cannot be used')
                ->body($this->filesMode
                    ? 'Only public PDFs and images from the Media Library can be used.'
                    : 'Only public images from the Media Library can be used.')
                ->warning()
                ->send();

            return;
        }

        $this->rawState($media->getKey());
        $this->partiallyRender();
    }

    #[Exposed]
    public function clearMedia(): void
    {
        $this->rawState(null);
        $this->partiallyRender();
    }

    /**
     * The filter narrows the grid to one image format: "all" or one of
     * jpg, png, webp, gif. The response also carries the filter chips
     * (each format that has at least one match, with its count, plus
     * "All"), counted against the same search text.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int, filter: string, filters: list<array{value: string, label: string, count: int}>, existing: list<string>}
     */
    #[Exposed]
    #[Renderless]
    public function searchLibrary(string $query = '', int $page = 1, string $filter = 'all'): array
    {
        $this->authorizeLibraryAccess();

        $page = max(1, $page);
        $perPage = 24;

        $base = $this->eligibleQuery();

        $trimmed = trim($query);

        if ($trimmed !== '') {
            $base = $base->where(function ($q) use ($trimmed): void {
                $q->where('title', 'like', "%{$trimmed}%")
                    ->orWhere('original_name', 'like', "%{$trimmed}%")
                    ->orWhere('alt_text', 'like', "%{$trimmed}%");
            });
        }

        $filters = $this->formatFilters($base);

        $filter = strtolower(trim($filter));

        if ($filter === 'all' || ! array_key_exists($filter, self::formatExtensions())) {
            $filter = 'all';
        } else {
            $base = $base->whereIn('extension', self::formatExtensions()[$filter]);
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

        $existing = $this->selectedId();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => $lastPage,
            'filter' => $filter,
            'filters' => $filters,
            'existing' => $existing === null ? [] : [(string) $existing],
        ];
    }

    /**
     * @return list<array{value: string, label: string, count: int}>
     */
    private function formatFilters(Builder $base): array
    {
        $counts = (clone $base)
            ->selectRaw('extension, count(*) as aggregate')
            ->groupBy('extension')
            ->pluck('aggregate', 'extension')
            ->all();

        $filters = [[
            'value' => 'all',
            'label' => 'All',
            'count' => array_sum(array_map('intval', $counts)),
        ]];

        foreach (self::formatExtensions() as $value => $extensions) {
            $count = 0;

            foreach ($extensions as $extension) {
                $count += (int) ($counts[$extension] ?? 0);
            }

            if ($count > 0) {
                $filters[] = [
                    'value' => $value,
                    'label' => strtoupper($value),
                    'count' => $count,
                ];
            }
        }

        return $filters;
    }

    /**
     * Image formats the picker filters by, with the stored extension
     * spellings each one covers (JPEGs are stored as both jpg and jpeg).
     * The PDF chip only appears when the grid can contain PDFs — the
     * chip list only includes formats with at least one match.
     *
     * @return array<string, list<string>>
     */
    private static function formatExtensions(): array
    {
        return [
            'jpg' => ['jpg', 'jpeg'],
            'png' => ['png'],
            'webp' => ['webp'],
            'gif' => ['gif'],
            'pdf' => ['pdf'],
        ];
    }

    private function selectedId(): ?int
    {
        return $this->normalizeId($this->getRawState());
    }

    private function normalizeId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        return null;
    }

    /**
     * The only records that may ever become a block image — or, in files
     * mode, a linked file. The block rules re-apply the same constraint
     * on save.
     */
    private function eligibleQuery(): Builder
    {
        $query = Media::query()
            ->where('visibility', Media::VISIBILITY_PUBLIC);

        if (! $this->filesMode) {
            return $query->where('category', Media::CATEGORY_IMAGE);
        }

        return $query->where(function (Builder $query): void {
            $query->where('category', Media::CATEGORY_IMAGE)
                ->orWhere('mime_type', 'application/pdf');
        });
    }

    /**
     * @return array{id: string, title: string, thumb: string|null, url: string, meta: string, kind: string}
     */
    private function card(Media $media): array
    {
        $resolver = app(MediaUrlResolver::class);

        return [
            'id' => (string) $media->getKey(),
            'title' => $media->title ?: $media->original_name,
            'thumb' => $media->isImage() ? $resolver->absoluteUrl($media, 'thumb') : null,
            'url' => route('media.file', $media),
            'meta' => $this->metaLine($media),
            'kind' => $media->isImage() ? 'image' : 'document',
        ];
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
            'thumb' => $media->isImage() ? $resolver->absoluteUrl($media, 'thumb') : null,
            'original' => $resolver->absoluteUrl($media),
            'dimensions' => ($media->width && $media->height) ? $media->width.' × '.$media->height : null,
            'size' => $media->formattedSize(),
            'extension' => Str::upper((string) $media->extension),
            'meta' => $this->metaLine($media),
            'kind' => $media->isImage() ? 'image' : 'document',
        ];
    }

    private function metaLine(Media $media): string
    {
        $parts = array_filter([
            Str::upper((string) $media->extension) ?: null,
            $media->formattedSize(),
            ($media->width && $media->height) ? $media->width.' × '.$media->height : null,
        ]);

        return implode(' · ', $parts);
    }

    private function authorizeLibraryAccess(): void
    {
        abort_unless(auth()->user()?->can(Permissions::MEDIA_VIEW), 403);
    }
}
