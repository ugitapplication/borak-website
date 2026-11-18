<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Gallery — an ordered set of Media Library images with a display variant.
 * Ordering is the repeater order; the underlying media records are never
 * deleted or mutated by the block.
 */
final class GalleryBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'gallery';
    }

    public function label(): string
    {
        return 'Gallery';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function description(): string
    {
        return 'An ordered grid of Media Library images.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleGroup;
    }

    public function defaultConfig(): array
    {
        return [
            'images' => [],
            'columns' => 3,
            'aspect' => 'landscape',
        ];
    }

    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:24'],
            'images.*' => ['array:media_id'],
            'images.*.media_id' => ['required', 'integer'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'aspect' => ['required', 'string', Rule::in(['landscape', 'square', 'portrait'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Repeater::make('images')
                ->label('Images')
                ->schema([
                    $this->publicImageSelect('media_id', 'Image')
                        ->required(),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(24)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => isset($state['media_id']) ? 'Image #'.$state['media_id'] : null)
                ->columnSpanFull(),
            Select::make('columns')
                ->label('Columns')
                ->options([2 => '2 columns', 3 => '3 columns', 4 => '4 columns'])
                ->default(3)
                ->native(false)
                ->required(),
            Select::make('aspect')
                ->label('Image shape')
                ->options(['landscape' => 'Landscape (4:3)', 'square' => 'Square (1:1)', 'portrait' => 'Portrait (3:4)'])
                ->default('landscape')
                ->native(false)
                ->required(),
        ];
    }

    public function mediaIds(array $config): array
    {
        return array_map(
            static fn (array $image): int => (int) ($image['media_id'] ?? 0),
            array_filter((array) ($config['images'] ?? []), 'is_array'),
        );
    }

    public function summary(array $config): ?string
    {
        $count = count((array) ($config['images'] ?? []));

        return $count > 0 ? $count.' image'.($count === 1 ? '' : 's') : null;
    }
}
