<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Three Reasons — ERA pinned slider (Phase 3 of the ERA homepage port).
 *
 * Three reasons to choose Borak, swapped by scroll inside a pinned
 * section: Real-Life Location / Built to stay / Boutique concept.
 * Content lives in code (the blade): the wording is the Arena
 * template's BENEFITS copy, adapted to Borak/Dhaka, and is a
 * PLACEHOLDER until HASAN approves Borak's own wording (port plan
 * §5 Q2) — it states no facts beyond "since 1991" and the three
 * Dhaka addresses, which are verified. The photographs are Media
 * Library images titled "Reasons — Real-Life Location",
 * "Reasons — Built to Stay" and "Reasons — Boutique Concept", else
 * the bundled photographs in public/images.
 */
final class ReasonsBlock extends Block
{
    public function type(): string
    {
        return 'reasons';
    }

    public function label(): string
    {
        return 'Three Reasons — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA pinned slider: three reasons to choose Borak, swapped by scroll.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquaresPlus;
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
                ->content('The three reasons and their photographs are fixed brand content — the wording is placeholder copy from the ERA reference template until Borak\u2019s own wording is approved. Photographs can be swapped in the Media Library under the titles "Reasons — Real-Life Location", "Reasons — Built to Stay" and "Reasons — Boutique Concept".')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Three reasons to choose Borak';
    }
}
