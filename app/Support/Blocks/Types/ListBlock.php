<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * List — an ordered or unordered list of short plain-text items.
 * Items are escaped on output; no markup is allowed inside an item.
 */
final class ListBlock extends Block
{
    public function type(): string
    {
        return 'list';
    }

    public function label(): string
    {
        return 'List';
    }

    public function category(): string
    {
        return 'Content';
    }

    public function description(): string
    {
        return 'A bullet, numbered or checked list of short items.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedListBullet;
    }

    public function defaultConfig(): array
    {
        return [
            'items' => ['Add your first item here.'],
            'style' => 'bullet',
        ];
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['string', 'max:200'],
            'style' => ['required', 'string', Rule::in(['bullet', 'number', 'check'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            Repeater::make('items')
                ->label('Items')
                ->simple(
                    TextInput::make('item')
                        ->label('Item')
                        ->required()
                        ->maxLength(200),
                )
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(20)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['item'] ?? null) ? $state['item'] : null)
                ->columnSpanFull(),
            Select::make('style')
                ->label('List style')
                ->options(['bullet' => 'Bullet list', 'number' => 'Numbered list', 'check' => 'Checked list'])
                ->default('bullet')
                ->native(false)
                ->required(),
        ];
    }

    public function summary(array $config): ?string
    {
        $count = count((array) ($config['items'] ?? []));

        return $count > 0 ? $count.' item'.($count === 1 ? '' : 's') : null;
    }
}
