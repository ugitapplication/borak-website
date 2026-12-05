<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Architecture — ERA pinned big type (Phase 4 of the ERA homepage
 * port).
 *
 * A 230vh pinned section: the word ARCHITECTURE at 13vw over a
 * parallax photograph, then a quote and a "Book a call" button.
 * Content lives in code (the blade). Copy is the reference
 * template's, adapted to Borak — "Contemporary lines, enduring
 * materials" and the quote about clean contemporary lines, warmth,
 * texture and structural strength — and is a PLACEHOLDER until
 * HASAN approves Borak's own wording (port plan §5 Q2). The
 * attribution ("Panel of World-Renowned & National Architects") is
 * template wording and is flagged for review: it must not be read
 * as a verified Borak claim. The photograph is the Media Library
 * image titled "Architecture — Photo", else the bundled Borak Biz
 * Centre photograph.
 */
final class ArchitectureBlock extends Block
{
    public function type(): string
    {
        return 'architecture';
    }

    public function label(): string
    {
        return 'Architecture — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA pinned ARCHITECTURE big type over a parallax photograph, with a quote.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBuildingOffice2;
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
                ->content('The headline, quote and attribution are fixed brand content — placeholder copy from the ERA reference template until Borak\u2019s own wording is approved. The photograph can be swapped in the Media Library under the title "Architecture — Photo"; until then the bundled Borak Biz Centre photograph is used. "Book a call" links to the contact page until Phase 5 wires the call modal.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Architecture pinned big type';
    }
}
