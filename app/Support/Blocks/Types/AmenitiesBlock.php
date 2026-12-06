<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Amenities — ERA pinned tabs (Phase 4 of the ERA homepage port).
 *
 * A pinned section whose background photograph swaps as you scroll
 * through five amenity tabs. DATA RULE: when the CMS holds two or
 * more active Amenity rows, those render (name, description, and
 * the row's custom icon image where one exists); the CMS holds only
 * one test row today, so the section falls back to the reference
 * template's five — Gated community / Swimming pool / Parking area /
 * Gym & wellness / Landscaping — as CLEARLY-MARKED PLACEHOLDER
 * copy. The placeholder descriptions state facilities that are NOT
 * verified for Borak (rooftop pool, gymnasium, "almost 50% open
 * space") and must be approved or replaced before go-live. No
 * amenity claim is invented beyond the template wording.
 */
final class AmenitiesBlock extends Block
{
    public function type(): string
    {
        return 'amenities';
    }

    public function label(): string
    {
        return 'Amenities — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA pinned amenity tabs: the background photograph swaps per tab.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSparkles;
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
                ->label('Amenities from the CMS — or placeholder')
                ->content('When two or more active Amenities exist in the CMS (Amenities in the admin panel), those render here. Until then the section shows five placeholder amenities from the ERA reference template — their facility descriptions are unverified and must be approved or replaced before go-live.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Amenities pinned tabs';
    }
}
