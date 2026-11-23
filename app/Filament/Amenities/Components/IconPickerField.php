<?php

namespace App\Filament\Amenities\Components;

use App\Models\Media;
use App\Support\Amenities\AmenityIcon;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * Visual icon picker for an amenity.
 *
 * One modal, two tabs: the 16 curated icons (stored as a stable key and
 * rendered as trusted inline SVG) and a custom image chosen from the Media
 * Library (stored on the sibling custom_icon_media_id field). A custom
 * image overrides the curated icon on the public site; picking one clears
 * the other so the two can never disagree.
 */
final class IconPickerField extends Field
{
    protected string $view = 'filament.amenities.icon-picker-field';

    /**
     * @return list<array{value: string, label: string, search: string, svg: string}>
     */
    public function icons(): array
    {
        return array_map(
            static fn (AmenityIcon $icon): array => [
                'value' => $icon->value,
                'label' => $icon->label(),
                'search' => $icon->searchText(),
                'svg' => $icon->svgBody(),
            ],
            AmenityIcon::cases(),
        );
    }

    /**
     * Provenance of the vendored icon set, shown in the picker footer.
     *
     * @return array{source: string, license: string, count: int}
     */
    public function catalog(): array
    {
        return [
            'source' => AmenityIcon::SOURCE,
            'license' => AmenityIcon::LICENSE,
            'count' => count(AmenityIcon::cases()),
        ];
    }

    public function selectedIcon(): ?AmenityIcon
    {
        $state = $this->getRawState();

        return AmenityIcon::fromStored(is_string($state) ? $state : null);
    }

    public function customIconId(): ?int
    {
        $value = $this->makeGetUtility()('custom_icon_media_id');

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', trim($value)) === 1) {
            return (int) trim($value);
        }

        return null;
    }

    /**
     * @return array{id: string, title: string, thumb: string|null, url: string}|null
     */
    public function customIconCard(): ?array
    {
        $id = $this->customIconId();

        if ($id === null) {
            return null;
        }

        $media = $this->eligibleCustomIconQuery()->whereKey($id)->first();

        if (! $media instanceof Media) {
            return null;
        }

        $resolver = app(MediaUrlResolver::class);

        return [
            'id' => (string) $media->getKey(),
            'title' => $media->title ?: $media->original_name,
            'thumb' => $resolver->absoluteUrl($media, 'thumb'),
            'url' => route('media.file', $media),
        ];
    }

    #[Exposed]
    public function selectIcon(?string $value): void
    {
        $icon = AmenityIcon::fromStored($value);

        $this->rawState($icon?->value);
        $this->makeSetUtility()('custom_icon_media_id', null);
        $this->partiallyRender();
    }

    #[Exposed]
    public function selectCustomIcon(int|string $mediaId): void
    {
        $this->authorizeLibraryAccess();

        $id = null;

        if (is_int($mediaId)) {
            $id = $mediaId;
        } elseif (is_string($mediaId) && preg_match('/^[1-9][0-9]*$/', trim($mediaId)) === 1) {
            $id = (int) trim($mediaId);
        }

        $media = $id === null ? null : $this->eligibleCustomIconQuery()->whereKey($id)->first();

        if (! $media instanceof Media) {
            Notification::make()
                ->title('That image cannot be used as an icon')
                ->body('Only public images from the Media Library can be used.')
                ->warning()
                ->send();

            return;
        }

        $this->makeSetUtility()('custom_icon_media_id', $media->getKey());
        $this->rawState(null);
        $this->partiallyRender();
    }

    #[Exposed]
    public function clearCustomIcon(): void
    {
        $this->makeSetUtility()('custom_icon_media_id', null);
        $this->partiallyRender();
    }

    /**
     * Visual page of the Media Library eligible as a custom icon.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, perPage: int, lastPage: int, existing: list<string>}
     */
    #[Exposed]
    #[Renderless]
    public function searchCustomIconLibrary(string $query = '', int $page = 1): array
    {
        $this->authorizeLibraryAccess();

        $page = max(1, $page);
        $perPage = 24;

        $base = $this->eligibleCustomIconQuery();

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

        $existing = $this->customIconId();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => $lastPage,
            'existing' => $existing === null ? [] : [(string) $existing],
        ];
    }

    /**
     * The only records that may ever become a custom icon. The form rule on
     * custom_icon_media_id re-applies the same constraint on save.
     */
    private function eligibleCustomIconQuery(): Builder
    {
        return Media::query()
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->where('category', Media::CATEGORY_IMAGE);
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
        ];
    }

    private function authorizeLibraryAccess(): void
    {
        abort_unless(auth()->user()?->can(Permissions::MEDIA_VIEW), 403);
    }
}
