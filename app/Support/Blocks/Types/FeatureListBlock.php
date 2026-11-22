<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Feature list — an ordered set of capability or principle statements.
 * Copy is authored by the editor; no icons or imagery are invented.
 */
final class FeatureListBlock extends Block
{
    public function type(): string
    {
        return 'feature_list';
    }

    public function label(): string
    {
        return 'Feature list';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'An ordered set of short, headed statements with supporting copy.';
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
                ['title' => 'Add your first feature here.', 'description' => null],
            ],
            'columns' => 3,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'intro' => ['nullable', 'string', 'max:600'],
            'items' => ['required', 'array', 'min:1', 'max:8'],
            'items.*' => ['array:title,description'],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.description' => ['nullable', 'string', 'max:400'],
            'columns' => ['required', 'integer', Rule::in([2, 3])],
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
                        ->maxLength(400),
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
        ];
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
