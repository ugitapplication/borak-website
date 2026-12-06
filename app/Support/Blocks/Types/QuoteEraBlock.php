<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Quote + Who We Are — ERA (Phase 3 of the ERA homepage port).
 *
 * The founder's quote beside a short Who We Are introduction, linking
 * to the About page. The quote text is the ONLY verified company line:
 * "Exceeding today's blueprint is our passion." (About page seed).
 * The unverified "Do good and do well" line must never appear here.
 * The portrait is the block's image, else the Media Library image
 * titled "Quote — Founder Portrait", else no portrait — the quote
 * stands alone rather than showing a wrong face.
 */
final class QuoteEraBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'quote-era';
    }

    public function label(): string
    {
        return 'Quote — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA founder quote with a short Who We Are introduction and a link to the About page.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChatBubbleLeftRight;
    }

    public function defaultConfig(): array
    {
        return [
            'portrait_media_id' => null,
            'note' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'portrait_media_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            $this->mediaPicker('portrait_media_id', 'Founder portrait')
                ->helperText('Optional. Falls back to the Media Library image titled "Quote — Founder Portrait", then no portrait.')
                ->columnSpanFull(),
            Placeholder::make('note')
                ->label('Fixed brand quote')
                ->content('The quote is the verified company line "Exceeding today\u2019s blueprint is our passion." — it is not editable here, and the unverified "Do good and do well" line must never be used.')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $id = $config['portrait_media_id'] ?? null;

        return $id !== null ? [(int) $id] : [];
    }

    public function summary(array $config): ?string
    {
        return 'Exceeding today\u2019s blueprint is our passion.';
    }
}
