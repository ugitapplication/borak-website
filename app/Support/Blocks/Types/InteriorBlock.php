<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Interior — ERA drag gallery (Phase 4 of the ERA homepage port).
 *
 * "The space to Live in": a parallax photograph pair followed by a
 * draggable gallery strip. Content lives in code (the blade).
 * Photographs are Media Library images titled "Interior — Living 1/2/3"
 * and "Interior — Kitchen 1/2", else the bundled interior photographs,
 * which are PLACEHOLDERS until Borak supplies its own interior
 * photography. The paragraph copy is the reference template's
 * wording (double-height entry, reception lobby, building-code
 * compliance, insulation, utility supplies) — PLACEHOLDER until
 * HASAN approves Borak's own wording; it states project claims
 * that are not verified here.
 */
final class InteriorBlock extends Block
{
    public function type(): string
    {
        return 'interior';
    }

    public function label(): string
    {
        return 'Interior — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA interior drag gallery: parallax photograph pair plus a draggable strip.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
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
                ->content('The heading, paragraph and gallery are fixed brand content. Photographs can be swapped in the Media Library under the titles "Interior — Living 1/2/3" and "Interior — Kitchen 1/2"; until then the bundled interior photographs (placeholders) are used. The paragraph wording is placeholder copy from the ERA reference template until Borak\u2019s own wording is approved.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Interior drag gallery';
    }
}
