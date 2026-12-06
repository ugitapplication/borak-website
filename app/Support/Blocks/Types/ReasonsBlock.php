<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Three Reasons — ERA pinned slider (Phase 3 of the ERA homepage port).
 *
 * Three reasons to choose Borak, swapped by scroll inside a pinned
 * section. The reasons are CMS-driven: the editor adds, removes and
 * reorders them in the repeater below, so the section works with 2,
 * 3, 4 or any number up to 6 — the pin height, the progress pager
 * and the rotating badge all derive from the actual count, never a
 * hard-coded 3.
 *
 * The wording ships as the Arena template's BENEFITS copy, adapted
 * to Borak/Dhaka — a PLACEHOLDER until HASAN approves Borak's own
 * wording (port plan §5 Q2). It states no facts beyond "since 1991"
 * and the three Dhaka addresses, which are verified. Each reason's
 * photograph is picked from the Media Library; with no photo the
 * blade falls back to the Media Library image titled
 * "Reasons — {title}" and then to a bundled photograph.
 */
final class ReasonsBlock extends Block
{
    use HasPublicImageSelect;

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
        return 'ERA pinned slider: reasons to choose Borak, swapped by scroll. Add, remove and reorder reasons — the pin, pager and badge follow the count.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquaresPlus;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => 'Three reasons to choose Borak',
            'reasons' => self::defaultReasons(),
        ];
    }

    /**
     * The three placeholder reasons (Arena BENEFITS copy, adapted to
     * Borak/Dhaka). Used as the block default and as the render
     * fallback when a stored block has no reasons configured.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultReasons(): array
    {
        return [
            [
                'title' => 'Real-Life Location',
                'description' => 'Nestled in Banani, Gulshan and Baridhara — Dhaka’s most established addresses — Borak Real Estate offers a rare balance of seclusion and seamless access to the city’s finest schools, clubs and business districts.',
                'caption' => 'Designed as a community, not a complex',
                'label' => null,
                'photo_media_id' => null,
            ],
            [
                'title' => 'Built to stay',
                'description' => 'Drawing on three decades of craft, the design blends contemporary architecture with natural materials, lush landscaping and thoughtfully planned spaces.',
                'caption' => 'Designed as a community, not a complex',
                'label' => null,
                'photo_media_id' => null,
            ],
            [
                'title' => 'Boutique concept',
                'description' => 'A curated portfolio of residences, commercial towers and five-star hotels — each designed around privacy, wellbeing and timeless urban living.',
                'caption' => 'Designed as a community, not a complex',
                'label' => null,
                'photo_media_id' => null,
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'reasons' => ['required', 'array', 'min:1', 'max:6'],
            'reasons.*' => ['array:title,description,caption,label,photo_media_id'],
            'reasons.*.title' => ['required', 'string', 'max:120'],
            'reasons.*.description' => ['required', 'string', 'max:500'],
            'reasons.*.caption' => ['nullable', 'string', 'max:120'],
            'reasons.*.label' => ['nullable', 'string', 'max:60'],
            'reasons.*.photo_media_id' => ['nullable', 'integer'],
            // Legacy key from the pre-CMS shape (the block only carried
            // a note). Existing rows still store it; the renderer merges
            // defaults then rejects unknown keys, so dropping it here
            // would make every already-seeded Reasons section vanish
            // until the seeder backfill runs. The seeder replaces the
            // whole config on those rows; the blade ignores this key.
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Small line above the section, for example “Three reasons to choose Borak”. Leave empty and the section uses the reason count instead.')
                ->maxLength(120)
                ->columnSpanFull(),
            Repeater::make('reasons')
                ->label('Reasons')
                ->helperText('Each reason is one slide in the pinned slider. Add, remove and drag to reorder — the pin length, progress line and rotating badge all follow how many reasons there are.')
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->helperText('Shown as a large serif headline, split across two lines.')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('description')
                        ->label('Description')
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                    TextInput::make('caption')
                        ->label('Caption (optional)')
                        ->helperText('Small capitals line under the description. Leave empty to hide it.')
                        ->maxLength(120),
                    TextInput::make('label')
                        ->label('Label (optional)')
                        ->helperText('Short tag shown above the title, for example “01”. Leave empty to hide it.')
                        ->maxLength(60),
                    $this->mediaPicker('photo_media_id', 'Photograph'),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(6)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? $state['title'] : null)
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach ((array) ($config['reasons'] ?? []) as $reason) {
            if (is_array($reason) && ($reason['photo_media_id'] ?? null) !== null) {
                $ids[] = (int) $reason['photo_media_id'];
            }
        }

        return $ids;
    }

    public function summary(array $config): ?string
    {
        $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

        if ($eyebrow !== '') {
            return $eyebrow;
        }

        $count = count((array) ($config['reasons'] ?? []));

        return $count > 0 ? $count.' reason'.($count === 1 ? '' : 's') : null;
    }
}
