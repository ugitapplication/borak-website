<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Feature list — About (ERA). The About page's principle panels (Our
 * Values, Vision and Mission): numbered panels on a dark band for
 * Values, calm light panels for Vision and Mission. No scroll stage —
 * the About page is editorial and calm; every item is always visible.
 *
 * Config shape mirrors the generic Feature list, plus `tone` (the
 * Values band is dark, Vision and Mission are light). An existing
 * About feature list converts by type change only.
 */
final class AboutFeatureListBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'about-feature-list';
    }

    public function label(): string
    {
        return 'Feature list — About (ERA)';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'About page panels: numbered value panels on a dark band, or calm light panels for parallel statements.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedListBullet;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a heading here.',
            'intro' => null,
            'items' => [
                ['title' => 'Add your first feature here.', 'description' => null, 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
            ],
            'columns' => 3,
            'presentation' => 'panels',
            'tone' => 'default',
            'anchor_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'intro' => ['nullable', 'string', 'max:600'],
            'items' => ['required', 'array', 'min:1', 'max:8'],
            'items.*' => ['array:title,description,image_media_id,link_label,link_url'],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.image_media_id' => ['nullable', 'integer'],
            'items.*.link_label' => ['nullable', 'string', 'max:60'],
            'items.*.link_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'columns' => ['required', 'integer', Rule::in([2, 3])],
            'presentation' => ['nullable', 'string', Rule::in(['stage', 'panels'])],
            'tone' => ['nullable', 'string', Rule::in(['default', 'dark'])],
            'anchor_id' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('intro')
                ->rows(2)
                ->maxLength(600)
                ->columnSpanFull(),
            Repeater::make('items')
                ->label('Items')
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('description')
                        ->rows(2)
                        ->maxLength(1000),
                    $this->mediaPicker('image_media_id', 'Image'),
                    TextInput::make('link_label')
                        ->label('Link label')
                        ->maxLength(60),
                    TextInput::make('link_url')
                        ->label('Link URL')
                        ->maxLength(255)
                        ->helperText('http(s), mailto, tel, or a root-relative path.'),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(8)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? $state['title'] : null)
                ->columnSpanFull(),
            Select::make('columns')
                ->label('Columns')
                ->options([2 => '2 columns', 3 => '3 columns'])
                ->default(3)
                ->native(false)
                ->required(),
            Select::make('tone')
                ->label('Section tone')
                ->options([
                    'default' => 'Light — calm panels on the page background',
                    'dark' => 'Dark — navy band (Our Values)',
                ])
                ->default('default')
                ->native(false)
                ->helperText('The About page renders panels only — there is no scroll stage here.'),
            TextInput::make('anchor_id')
                ->label('Anchor ID')
                ->maxLength(60)
                ->helperText('Optional. Lets other pages link straight to this section, e.g. "core-values".')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach ((array) ($config['items'] ?? []) as $item) {
            if (is_array($item) && ($item['image_media_id'] ?? null) !== null) {
                $ids[] = (int) $item['image_media_id'];
            }
        }

        return $ids;
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        if ($heading !== '') {
            return $heading;
        }

        $count = count((array) ($config['items'] ?? []));

        return $count > 0 ? $count.' item'.($count === 1 ? '' : 's') : null;
    }
}
