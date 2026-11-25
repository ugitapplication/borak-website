<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Project map — every published project with coordinates, pinned on
 * a map. The pins come from the project records themselves
 * (latitude/longitude, filled by hand or from a pasted Maps link);
 * the block owns only the section's copy. With a Google Maps API key
 * in site settings the map is Google Maps; without one it is Leaflet
 * over OpenStreetMap — no key, no billing. If a map cannot run, the
 * same projects render as a location list, and with no located
 * projects the section renders nothing at all.
 */
final class ProjectMapBlock extends Block
{
    public function type(): string
    {
        return 'project_map';
    }

    public function label(): string
    {
        return 'Project map';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function description(): string
    {
        return 'All published projects with coordinates, pinned on a Google Map.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMapPin;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a heading here.',
            'intro' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(60)
                ->helperText('Optional small label above the heading, e.g. "Locations".')
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(160)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('intro')
                ->rows(2)
                ->maxLength(300)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }
}
