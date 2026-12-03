<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Three doors — the homepage's three-way routing section.
 *
 * A fixed section (HomepageSections, after Featured projects): three
 * full-bleed photographic panels — Landowners, Buyers, Careers — each
 * one link. Content lives in code: the headlines, labels and links are
 * navigation copy, not editor copy. The photographs come from the Media
 * Library by title ("Doors — Landowners", "Doors — Buyers",
 * "Doors — Careers"), with a bundled photograph as the fallback, so the
 * admin can swap any panel's photograph without a code change.
 *
 * No editable fields: the form is a single read-only note saying so.
 * The nullable `note` key stays in the rules and defaults only so
 * stored configs still validate (the PropertySearchBlock precedent:
 * a fixed block whose form writes nothing still needs a non-empty
 * contract for BlockRegistryTest).
 */
final class DoorsBlock extends Block
{
    public function type(): string
    {
        return 'doors';
    }

    public function label(): string
    {
        return 'Three doors';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'Three photographic doors routing visitors to Landowners, Projects and Contact.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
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
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Placeholder::make('about')
                ->label('About this section')
                ->content('This section is fixed: three doors linking to Landowners, Projects and Contact. The photographs come from the Media Library — upload an image titled “Doors — Landowners”, “Doors — Buyers” or “Doors — Careers” to change one. Turn the section off with the “Visible on the page” toggle.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Three doors';
    }
}
