<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Location — ERA horizontal scroll (Phase 4 of the ERA homepage port).
 *
 * A 420vh pinned section that scrolls sideways on desktop: concept
 * panel → big place names (Banani / Gulshan / Baridhara) → a coastline
 * SVG path that draws itself as you scroll, from Hazrat Shahjalal
 * International Airport to Hatirjheel. Content lives in code (the
 * blade). CONTENT RULE: no drive times or distances anywhere — the
 * reference template lists none, and none are invented here. The
 * place names are real Dhaka addresses and the path sub-labels are
 * real Borak project names from the CMS (Borak Mehnur, Acropolis,
 * Borak Park Valley).
 *
 * The Project Map is merged into this section: the final panel lists
 * published projects that have coordinates (the project-map data),
 * each with a link to its page. With no located projects that panel
 * renders nothing — no second map is built.
 */
final class LocationBlock extends Block
{
    public function type(): string
    {
        return 'location';
    }

    public function label(): string
    {
        return 'Location — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA horizontal scroll: concept, Dhaka addresses and a coastline path that draws as you scroll.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMapPin;
    }

    public function defaultConfig(): array
    {
        return [
            'note' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Placeholder::make('note')
                ->label('Fixed brand section')
                ->content('The concept copy, place names and coastline path are fixed brand content — no drive times or distances are shown. The final panel lists published projects with coordinates from the CMS (the project-map data); it stays empty until projects carry coordinates.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Location horizontal scroll';
    }
}
