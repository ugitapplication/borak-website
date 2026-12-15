<?php

namespace App\Filament\Resources\Navigation\Concerns;

use App\Models\NavigationItem;
use Illuminate\Validation\ValidationException;

trait PreparesNavigationItemData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeNavigationData(array $data): array
    {
        $linkType = $data['link_type'] ?? null;

        unset($data['link_type']);

        $data['label'] = trim((string) ($data['label'] ?? ''));
        $data['url'] = filled($data['url'] ?? null) ? trim((string) $data['url']) : null;
        $data['page_id'] = filled($data['page_id'] ?? null) ? (int) $data['page_id'] : null;
        $data['media_id'] = filled($data['media_id'] ?? null) ? (int) $data['media_id'] : null;
        $data['parent_id'] = filled($data['parent_id'] ?? null) ? (int) $data['parent_id'] : null;
        $data['location'] = (string) ($data['location'] ?? NavigationItem::LOCATION_HEADER);
        $data['target'] = (string) ($data['target'] ?? NavigationItem::TARGET_SELF);
        $data['sort_order'] = max(0, (int) ($data['sort_order'] ?? 0));
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($linkType === 'page') {
            $data['url'] = null;
            $data['media_id'] = null;
        } elseif ($linkType === 'url') {
            $data['page_id'] = null;
            $data['media_id'] = null;
        } elseif ($linkType === 'file') {
            $data['page_id'] = null;
            $data['url'] = null;
        } else {
            throw ValidationException::withMessages([
                'data.link_type' => 'Choose whether this item links to a CMS page, a custom URL or a file.',
            ]);
        }

        if ($data['page_id'] === null && $data['url'] === null && $data['media_id'] === null) {
            $attribute = match ($linkType) {
                'url' => 'data.url',
                'file' => 'data.media_id',
                default => 'data.page_id',
            };

            $message = match ($linkType) {
                'url' => 'Enter a custom URL.',
                'file' => 'Choose a file.',
                default => 'Select a CMS page.',
            };

            throw ValidationException::withMessages([
                $attribute => $message,
            ]);
        }

        return $data;
    }
}
