<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Map — a server-rendered Google Maps embed for a street address.
 * No JavaScript is involved: the map is a plain iframe, the address is
 * always shown as visible text, and the zoom is a validated integer.
 */
final class MapBlock extends Block
{
    public function type(): string
    {
        return 'map';
    }

    public function label(): string
    {
        return 'Map';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function description(): string
    {
        return 'A Google Maps embed for a street address.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedGlobeAlt;
    }

    public function defaultConfig(): array
    {
        return [
            'address' => 'Dhaka, Bangladesh',
            'zoom' => 15,
        ];
    }

    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:255'],
            'zoom' => ['required', 'integer', 'min:10', 'max:18'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('address')
                ->label('Address')
                ->helperText('The street address shown on the map, for example a building address.')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('zoom')
                ->label('Zoom level')
                ->numeric()
                ->minValue(10)
                ->maxValue(18)
                ->default(15)
                ->required()
                ->helperText('10 is a wide view, 18 is street level.'),
        ];
    }

    public function summary(array $config): ?string
    {
        $address = trim((string) ($config['address'] ?? ''));

        return $address !== '' ? $address : null;
    }
}
