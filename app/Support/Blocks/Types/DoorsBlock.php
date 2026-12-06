<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;

/**
 * Partners & Buyers — the homepage's two-way routing section (ERA Connect).
 *
 * Two photographic panels — Buyers first, Landowners second — each one
 * a link, on a cream section under a centred serif headline. Each panel
 * shows its kicker, its serif headline, a short description and a pill
 * button. There is no Careers panel.
 *
 * Everything is CMS-driven: the section eyebrow and headline, and each
 * panel's kicker, headline, description, button label, link and
 * photograph. Photographs come from the Media Library picker, falling
 * back to the Media record titled "Doors — Buyers" / "Doors —
 * Landowners", then to the bundled fallback — a stock interior for
 * Buyers, the landowners hero for Landowners. The Buyers panel also
 * falls back to the first published project's cover before the bundled
 * photograph. The admin swaps any panel's photograph by picking one in
 * the editor or uploading an image under the matching title.
 *
 * Descriptions are capped at 200 characters so the panels never look
 * messy (HASAN, 2026-12-06).
 */
final class DoorsBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'doors';
    }

    public function label(): string
    {
        return 'Partners & Buyers';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'Two photographic doors routing visitors to Buyers and Landowners.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public static function defaultEyebrow(): string
    {
        return 'Partners & Buyers';
    }

    public static function defaultHeadline(): string
    {
        return 'Build with us,<br>live with us';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaultPanels(): array
    {
        return [
            'buyers' => [
                'kicker' => 'For Buyers',
                'headline' => 'Find your next address',
                'description' => 'Explore residences and commercial spaces crafted for comfort, light and lasting value in Dhaka\'s most established neighbourhoods.',
                'button_label' => 'Explore Buyers',
                'link' => route('buyers.index', [], false),
                'photo_media_id' => null,
            ],
            'landowners' => [
                'kicker' => 'For Land Owners',
                'headline' => 'Partner with Borak',
                'description' => 'Unlock the true potential of your land through a transparent, timely and high-value partnership with a trusted developer since 1991.',
                'button_label' => 'Explore Land Owners',
                'link' => route('landowners.index', [], false),
                'photo_media_id' => null,
            ],
        ];
    }

    public function defaultConfig(): array
    {
        return array_merge([
            'eyebrow' => self::defaultEyebrow(),
            'headline' => self::defaultHeadline(),
            'note' => null,
        ], self::defaultPanels());
    }

    public function rules(): array
    {
        $panel = [
            'kicker' => ['required', 'string', 'max:60'],
            'headline' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:200'],
            'button_label' => ['required', 'string', 'max:60'],
            'link' => ['required', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'photo_media_id' => ['nullable', 'integer'],
        ];

        $rules = [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:200'],
            'buyers' => ['required', 'array:kicker,headline,description,button_label,link,photo_media_id'],
            'landowners' => ['required', 'array:kicker,headline,description,button_label,link,photo_media_id'],
            // Legacy key from the pre-CMS shape (the block only carried
            // a note). Existing rows still store it; the renderer merges
            // defaults then rejects unknown keys, so dropping it here
            // would make every already-seeded Doors section vanish
            // until the seeder backfill runs. The blade ignores it.
            'note' => ['nullable', 'string', 'max:500'],
        ];

        foreach (['buyers', 'landowners'] as $panelKey) {
            foreach ($panel as $field => $fieldRules) {
                $rules["{$panelKey}.{$field}"] = $fieldRules;
            }
        }

        return $rules;
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Small line above the section headline, for example “Partners & Buyers”.')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('headline')
                ->label('Headline')
                ->helperText('Large centred serif headline. Use <br> to break it onto two lines, for example “Build with us,<br>live with us”.')
                ->maxLength(200)
                ->columnSpanFull(),
            $this->panelFieldset('buyers', 'Buyers panel'),
            $this->panelFieldset('landowners', 'Landowners panel'),
        ];
    }

    private function panelFieldset(string $key, string $label): Fieldset
    {
        return Fieldset::make($label)
            ->schema([
                TextInput::make('kicker')
                    ->label('Kicker')
                    ->helperText('Small capitals line above the headline, for example “For Buyers”.')
                    ->required()
                    ->maxLength(60),
                TextInput::make('headline')
                    ->label('Headline')
                    ->required()
                    ->maxLength(120),
                Textarea::make('description')
                    ->label('Description')
                    ->helperText('Short — keep it to about two lines so the panel stays clean (200 characters maximum).')
                    ->required()
                    ->rows(2)
                    ->maxLength(200),
                TextInput::make('button_label')
                    ->label('Button label')
                    ->required()
                    ->maxLength(60),
                TextInput::make('link')
                    ->label('Link')
                    ->helperText('Where the whole panel links to, for example /buyers.')
                    ->required()
                    ->maxLength(255),
                $this->mediaPicker('photo_media_id', 'Photograph'),
            ])
            ->statePath($key)
            ->columnSpanFull();
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach (['buyers', 'landowners'] as $panelKey) {
            $photoId = $config[$panelKey]['photo_media_id'] ?? null;

            if ($photoId !== null) {
                $ids[] = (int) $photoId;
            }
        }

        return $ids;
    }

    public function summary(array $config): ?string
    {
        $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

        return $eyebrow !== '' ? $eyebrow : 'Partners & Buyers';
    }
}
