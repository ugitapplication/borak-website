<?php

namespace App\Support\Blocks\Concerns;

use App\Models\Media;
use Filament\Forms\Components\Select;

/**
 * Shared editor field for picking a single public image from the Media
 * Library. Searchable; stores the media ID. The option label resolves
 * through getOptionLabelUsing so the saved value always renders a readable
 * name even when it is outside the current search page.
 */
trait HasPublicImageSelect
{
    protected function publicImageSelect(string $field, string $label = 'Image'): Select
    {
        return Select::make($field)
            ->label($label)
            ->searchable()
            ->getSearchResultsUsing(function (string $search): array {
                return Media::query()
                    ->where('category', Media::CATEGORY_IMAGE)
                    ->where('visibility', Media::VISIBILITY_PUBLIC)
                    ->where('original_name', 'like', '%'.$search.'%')
                    ->orderBy('original_name')
                    ->limit(50)
                    ->pluck('original_name', 'id')
                    ->all();
            })
            ->getOptionLabelUsing(fn (mixed $value): ?string => Media::query()
                ->whereKey($value)
                ->where('visibility', Media::VISIBILITY_PUBLIC)
                ->value('original_name'))
            ->placeholder('Search the Media Library…');
    }
}
