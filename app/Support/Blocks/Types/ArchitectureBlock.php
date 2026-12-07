<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Architecture — ERA pinned big type (Phase 4 of the ERA homepage
 * port), now CMS-driven and company-level.
 *
 * A 230vh pinned section: the word ARCHITECTURE at 13vw over a
 * parallax photograph, then a quote and a "Book a call" button.
 *
 * CMS-driven: the eyebrow, quote and attribution are editable in
 * admin. The eyebrow and quote fall back to the placeholder ERA
 * copy below when empty — that copy is the reference template's,
 * adapted to Borak, and is a PLACEHOLDER until HASAN approves
 * Borak's own wording (port plan §5 Q2). The attribution has NO
 * fallback: it defaults to empty and renders nothing when empty.
 * The old template attribution ("Panel of World-Renowned &
 * National Architects") is UNVERIFIED template wording — it must
 * never render by default, and appears only if an admin explicitly
 * types Borak's real attribution into the field.
 *
 * Company-level: the section is about how Borak designs and
 * builds (contemporary lines, enduring materials, structural
 * strength). It names no specific project's architects and claims
 * no specific panel.
 *
 * The photograph is the Media Library image titled
 * "Architecture — Photo", else the bundled Borak Biz Centre
 * photograph.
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
        return 'ERA pinned ARCHITECTURE big type over a parallax photograph, with a CMS-driven quote.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBuildingOffice2;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => self::defaultEyebrow(),
            'quote' => self::defaultQuote(),
            'attribution' => null,
            'note' => null,
        ];
    }

    /**
     * The small caps line above the quote — placeholder ERA copy
     * until Borak's own wording is approved.
     */
    public static function defaultEyebrow(): string
    {
        return 'Contemporary lines, enduring materials';
    }

    /**
     * The large serif quote — placeholder ERA copy until Borak's
     * own wording is approved.
     */
    public static function defaultQuote(): string
    {
        return 'The architecture of Borak Real Estate balances clean contemporary lines with warmth, texture and super structural strength.';
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'quote' => ['nullable', 'string', 'max:500'],
            'attribution' => ['nullable', 'string', 'max:200'],
            // Legacy key from the pre-CMS shape (the block only
            // carried a note). Existing rows still store it; the
            // renderer merges defaults then rejects unknown keys,
            // so dropping it here would make every already-seeded
            // Architecture section vanish. The blade ignores it.
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->default(self::defaultEyebrow())
                ->helperText('Small line above the quote, shown in capitals. Placeholder ERA copy — replace it with Borak’s own wording when it is approved.')
                ->maxLength(120)
                ->columnSpanFull(),
            Textarea::make('quote')
                ->label('Quote')
                ->default(self::defaultQuote())
                ->helperText('The large serif quote about how Borak designs and builds. Placeholder ERA copy — replace it with Borak’s own wording when it is approved.')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),
            Textarea::make('attribution')
                ->label('Attribution (optional)')
                ->helperText('Who the quote is from, shown under it in small capitals — one line per row. Leave empty to show no attribution at all. The old template line “Panel of World-Renowned & National Architects” is unverified template wording and must not be used unless Borak’s real attribution is approved.')
                ->rows(2)
                ->maxLength(200)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

        return $eyebrow !== '' ? $eyebrow : 'Architecture pinned big type';
    }
}
