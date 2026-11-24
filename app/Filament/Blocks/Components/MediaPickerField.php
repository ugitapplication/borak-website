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
 * Visual image picker for a block.
 *
 * One modal, three tabs: the Media Library (thumbnails + search), a new
 * upload, and an image URL. The picker stores the media ID and shows the
 * chosen image as a thumbnail with its file name, type, size and
 * dimensions — never a bare file name. Uploads and URLs go through the
 * visual editor's media endpoints, so the same validation and SSRF guards
 * apply; the Library tab lists public images only, and the upload and URL
 * tabs are hidden without the media.upload permission.
 */
final class MediaPickerField extends Field
{
    protected string $view = 'filament.blocks.media-picker-field';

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
        return route('api.visual-editor.media.upload');
    }

    public function fromUrlEndpoint(): string
    {
        return route('api.visual-editor.media.from-url');
    }

    #[Exposed]
    public function selectMedia(int|string $mediaId): void
    {
        $this->authorizeLibraryAccess();

        $id = $this->normalizeId($mediaId);

        $media = $id === null ? null : $this->eligibleQuery()->whereKey($id)->first();

        if (! $media instanceof Media) {
            Notification::make()
                ->title('That image cannot be used')
                ->body('Only public images from the Media Library can be used.')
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
     * Visual page of the Media Library eligible for a block image.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int, existing: list<string>}
     */
    #[Exposed]
    #[Renderless]
    public function searchLibrary(string $query = '', int $page = 1): array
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
            'existing' => $existing === null ? [] : [(string) $existing],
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
     * The only records that may ever become a block image. The block rules
     * re-apply the same constraint on save.
     */
    private function eligibleQuery(): Builder
    {
        return Media::query()
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->where('category', Media::CATEGORY_IMAGE);
    }

    /**
     * @return array{id: string, title: string, thumb: string|null, url: string, meta: string}
     */
    private function card(Media $media): array
    {
        $resolver = app(MediaUrlResolver::class);

        return [
            'id' => (string) $media->getKey(),
            'title' => $media->title ?: $media->original_name,
            'thumb' => $resolver->absoluteUrl($media, 'thumb'),
            'url' => route('media.file', $media),
            'meta' => $this->metaLine($media),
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
            'thumb' => $resolver->absoluteUrl($media, 'thumb'),
            'original' => $resolver->absoluteUrl($media),
            'dimensions' => ($media->width && $media->height) ? $media->width.' × '.$media->height : null,
            'size' => $media->formattedSize(),
            'extension' => Str::upper((string) $media->extension),
            'meta' => $this->metaLine($media),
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
