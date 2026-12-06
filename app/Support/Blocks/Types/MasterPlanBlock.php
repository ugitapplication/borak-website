<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Master Plan — ERA draggable aerial (Phase 4 of the ERA homepage
 * port).
 *
 * A Dhaka aerial photograph you can drag sideways, with three slow
 * cloud marquee layers drifting above it. Content lives in code
 * (the blade): the caption lines are the reference template's —
 * "Banani, Gulshan & Baridhara / Dhaka / Bangladesh" — and state no
 * facts. The photograph is the Media Library image titled
 * "Master Plan — Dhaka Aerial", else the bundled Dhaka aerial
 * photograph, which is a PLACEHOLDER until Borak supplies its own
 * aerial.
 */
final class MasterPlanBlock extends Block
{
    public function type(): string
    {
        return 'masterplan';
    }

    public function label(): string
    {
        return 'Master Plan — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA draggable Dhaka aerial with drifting cloud marquee layers.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedMap;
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
                ->content('The caption lines are fixed. The aerial photograph can be swapped in the Media Library under the title "Master Plan — Dhaka Aerial"; until then the bundled Dhaka aerial photograph (a placeholder) is used.')
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        return 'Master Plan draggable aerial';
    }
}
