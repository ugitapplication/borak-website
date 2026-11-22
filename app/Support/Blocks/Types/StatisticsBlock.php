<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Statistics — a row of label/value pairs with optional supporting text.
 * Figures are entered by the author as strings (e.g. "1,200+"), so no
 * formatting assumptions are baked into the block.
 */
final class StatisticsBlock extends Block
{
    public function type(): string
    {
        return 'statistics';
    }

    public function label(): string
    {
        return 'Statistics';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A row of headline numbers with labels and optional supporting notes.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChartBar;
    }

    public function defaultConfig(): array
    {
        return [
            'items' => [
                ['label' => 'Add a label here.', 'value' => '0', 'description' => null],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:6'],
            'items.*' => ['array:label,value,description'],
            'items.*.label' => ['required', 'string', 'max:120'],
            'items.*.value' => ['required', 'string', 'max:40'],
            'items.*.description' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Repeater::make('items')
                ->label('Statistics')
                ->schema([
                    TextInput::make('value')
                        ->label('Value')
                        ->required()
                        ->maxLength(40),
                    TextInput::make('label')
                        ->label('Label')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('description')
                        ->label('Supporting note')
                        ->maxLength(160)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(6)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? $state['label'] : null)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $count = count((array) ($config['items'] ?? []));

        return $count > 0 ? $count.' statistic'.($count === 1 ? '' : 's') : null;
    }
}
