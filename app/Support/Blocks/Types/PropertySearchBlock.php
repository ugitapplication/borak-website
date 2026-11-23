<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Support\Icons\Heroicon;

/**
 * Property Search — a GET search form that sends visitors to the public
 * projects listing. Field names match ProjectFilterService exactly
 * (category, location, size, status, search). Options come from the
 * database — active categories with published projects, size bands and
 * statuses from the service — never from hard-coded lists. No price
 * field exists: prices are not shown or filtered on. The bar renders as
 * a floating glass panel overlapping the bottom of the hero, so it has
 * no heading: the heading/eyebrow keys stay in the rules and defaults
 * only so stored configs still validate.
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
        return 'A glass search bar floating over the bottom of the hero, sending visitors to the projects listing.';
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
        // No editable fields: the glass bar shows no heading and every
        // option comes from the database.
        return [];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : 'Property search';
    }
}
