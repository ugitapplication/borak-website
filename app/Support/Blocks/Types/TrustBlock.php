<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Trust accordion + Leadership strip — ERA (Phase 3 of the ERA
 * homepage port).
 *
 * An accordion of four trust items (Developer / Sales & Marketing /
 * RAJUK approved / Since 1991) with the board leadership strip
 * beneath it. Content lives in code (the blade) except the people:
 * the strip pulls the board group from the CMS — names, positions
 * and portraits are admin-entered data, never invented. The strip
 * deliberately renders NO quotation: the Chairperson's stored quote
 * contains the unverified "Do good and do well" line, which must
 * not ship. The RAJUK item makes no blanket company claim —
 * approval is per project, and the item says so; it still needs
 * Sales / Company Secretary verification (port plan §5 Q3).
 */
final class TrustBlock extends Block
{
    public function type(): string
    {
        return 'trust';
    }

    public function label(): string
    {
        return 'Trust & Leadership — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA trust accordion with the board leadership strip beneath it.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedShieldCheck;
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
                ->label('Fixed trust section')
                ->content('The four accordion items are fixed copy. The RAJUK item states that approval is per project and still needs Sales / Company Secretary verification. The leadership strip below it is automatic: it shows the board group from the CMS (People → Leadership Groups).')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Trust accordion + board leadership';
    }
}
