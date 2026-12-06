<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Landmarks — a full-bleed showcase of Borak's renowned landmarks
 * (ERA design, 2026-12-06, HASAN).
 *
 * One landmark per slide: a meta row (levels + category), a short
 * description, an optional Explore button, a HUGE centred Gloock
 * category title overlapping the top of a full-width photograph,
 * and a prev/counter/next pager below the photo. The slider is
 * click-driven (no auto-advance); with a single landmark the pager
 * hides, and with no landmarks the section renders nothing.
 *
 * Landmarks are for SHOWING, not selling: the Westin is a hotel and
 * the Unique Trade Centre a commercial complex, so neither belongs
 * in the for-sale project listing. The Explore button therefore has
 * NO destination by default — it renders only when BOTH a label and
 * a URL are set in admin, and never as a dead link.
 *
 * Photographs are picked from the Media Library; with no photo the
 * blade falls back to the Media Library image titled
 * "Landmarks — {name}" and then to a bundled placeholder tower
 * photograph (stock, not the real building — the company supplies
 * the real photographs before go-live).
 */
final class LandmarksBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'landmarks';
    }

    public function label(): string
    {
        return 'Landmarks';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'Full-bleed landmark showcase: one landmark per slide, huge category title over the photograph, prev/counter/next pager.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedBuildingOffice2;
    }

    public function defaultConfig(): array
    {
        return [
            'landmarks' => self::defaultLandmarks(),
        ];
    }

    /**
     * The two default landmarks. The Westin description is HASAN's
     * reference wording (CMS-editable); the UTC description is
     * assembled from the verified Trust/About copy already on the
     * site. Neither landmark carries a button by default — the
     * destination is undecided (the Westin's listing status needs
     * Sales verification).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultLandmarks(): array
    {
        return [
            [
                'name' => 'The Westin Dhaka',
                'category' => 'Hospitality',
                'category_label' => 'Five-star hotel',
                'levels' => '23',
                'description' => 'The Westin Dhaka — the first self-owned real five-star hotel in Bangladesh, a 23-storied icon that shaped the country’s hospitality landscape.',
                'button_label' => null,
                'button_url' => null,
                'photo_media_id' => null,
            ],
            [
                'name' => 'Unique Trade Centre',
                'category' => 'Commercial',
                'category_label' => 'Intelligent commercial complex',
                'levels' => '20',
                'description' => 'Unique Trade Centre — the country’s first intelligent commercial complex with multi-level basements, a 20-storied landmark at the heart of Dhaka.',
                'button_label' => null,
                'button_url' => null,
                'photo_media_id' => null,
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'landmarks' => ['required', 'array', 'min:1', 'max:6'],
            'landmarks.*' => ['array:name,category,category_label,levels,description,button_label,button_url,photo_media_id'],
            'landmarks.*.name' => ['required', 'string', 'max:120'],
            'landmarks.*.category' => ['required', 'string', 'max:60'],
            'landmarks.*.category_label' => ['nullable', 'string', 'max:60'],
            'landmarks.*.levels' => ['nullable', 'string', 'max:10'],
            'landmarks.*.description' => ['required', 'string', 'max:500'],
            'landmarks.*.button_label' => ['nullable', 'string', 'max:60'],
            'landmarks.*.button_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'landmarks.*.photo_media_id' => ['nullable', 'integer'],
        ];
    }

    public function formSchema(): array
    {
        return [
            Repeater::make('landmarks')
                ->label('Landmarks')
                ->helperText('Each landmark is one slide in the showcase. Add, remove and drag to reorder. Landmarks are for showing, not selling — the Explore button only appears when both a label and a link are set.')
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->helperText('The landmark’s name, for example “The Westin Dhaka”. Shown in the description and used to find its photograph.')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('category')
                        ->label('Category')
                        ->helperText('The HUGE title over the photograph, for example “Hospitality”. Keep it to one short word.')
                        ->required()
                        ->maxLength(60),
                    TextInput::make('category_label')
                        ->label('Category label (optional)')
                        ->helperText('Shown in the meta row, for example “Five-star hotel”. Leave empty to hide it.')
                        ->maxLength(60),
                    TextInput::make('levels')
                        ->label('Levels (optional)')
                        ->helperText('Shown in the meta row, for example “23”. Leave empty to hide it.')
                        ->maxLength(10),
                    Textarea::make('description')
                        ->label('Description')
                        ->helperText('Two or three lines in the meta row. Keep it factual — no invented claims.')
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                    TextInput::make('button_label')
                        ->label('Button label (optional)')
                        ->helperText('The Explore button only renders when both a label and a link are set. Leave both empty for no button.')
                        ->maxLength(60),
                    TextInput::make('button_url')
                        ->label('Button link (optional)')
                        ->helperText('Where the Explore button goes, for example /projects/the-westin-dhaka. Leave empty for no button.')
                        ->maxLength(255),
                    $this->mediaPicker('photo_media_id', 'Photograph'),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(6)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null) ? $state['name'] : null)
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach ((array) ($config['landmarks'] ?? []) as $landmark) {
            if (is_array($landmark) && ($landmark['photo_media_id'] ?? null) !== null) {
                $ids[] = (int) $landmark['photo_media_id'];
            }
        }

        return $ids;
    }

    public function summary(array $config): ?string
    {
        $landmarks = (array) ($config['landmarks'] ?? []);
        $first = $landmarks[0] ?? null;
        $name = is_array($first) ? trim((string) ($first['name'] ?? '')) : '';

        if ($name !== '') {
            return $name.(count($landmarks) > 1 ? ' +'.(count($landmarks) - 1).' more' : '');
        }

        return count($landmarks) > 0 ? count($landmarks).' landmark'.(count($landmarks) === 1 ? '' : 's') : null;
    }
}
