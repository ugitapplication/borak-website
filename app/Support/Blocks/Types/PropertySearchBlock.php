<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Property Search — a GET search form that sends visitors to the public
 * projects listing. Field names match ProjectFilterService exactly
 * (category, location, size, status, search). Options come from the
 * database — active categories with published projects, size bands and
 * statuses from the service — never from hard-coded lists. No price
 * field exists: prices are not shown or filtered on.
 */
final class PropertySearchBlock extends Block
{
    public function type(): string
    {
        return 'property_search';
    }

    public function label(): string
    {
        return 'Property Search';
    }

    public function category(): string
    {
        return 'Real estate';
    }

    public function description(): string
    {
        return 'A search form sending visitors to the projects listing.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedHomeModern;
    }

    public function defaultConfig(): array
    {
        return [
            'heading' => null,
            'eyebrow' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:180'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('heading')
                ->label('Heading')
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : 'Property search';
    }
}
