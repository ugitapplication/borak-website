<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Hero — ERA pinned (Phase 2 of the ERA homepage port).
 *
 * A fixed section (HomepageSections, first): the pinned 170vh hero with
 * the "BORAK REAL ESTATE" mask-rise headline, "Bangladesh" script, the
 * "A place BY DAY / BY NIGHT to call your own" sub-headline, three
 * hotspot pins and the circular "Explore our projects" button to the
 * projects list. The headline, script, tabs and button are fixed brand
 * copy in code; the hotspot pins are editable below.
 *
 * The photographs are the only editable fields: the day photograph is
 * the block's background image, else the Media Library image titled
 * "Homepage — Hero Day", else the bundled Park Valley photograph. The
 * night photograph is picked the same way, in the block itself. Night
 * is a dusk filter over the day photograph unless a night photograph
 * is picked (or a Media Library image titled "Homepage — Hero Night"
 * exists), in which case the two photographs crossfade. The old
 * Direction B `hero` block stays registered for other pages (About,
 * etc.); the homepage registry prefers this type.
 */
final class HeroEraBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'hero-era';
    }

    public function label(): string
    {
        return 'Hero — ERA pinned';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA pinned hero: Borak Real Estate headline, day/night photograph, hotspot pins and an Explore projects button.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedWindow;
    }

    public function defaultConfig(): array
    {
        return [
            'background_media_id' => null,
            'night_media_id' => null,
            'tips' => $this->defaultTips(),
            'note' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'background_media_id' => ['nullable', 'integer'],
            'night_media_id' => ['nullable', 'integer'],
            'tips' => ['nullable', 'array', 'max:3'],
            'tips.*.id' => ['nullable', 'string', 'max:40'],
            'tips.*.title' => ['required', 'string', 'max:80'],
            'tips.*.text' => ['required', 'string', 'max:300'],
            'tips.*.x' => ['required', 'integer', 'min:0', 'max:100'],
            'tips.*.y' => ['required', 'integer', 'min:0', 'max:100'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            $this->mediaPicker('background_media_id', 'Day photograph')
                ->helperText('Optional. Falls back to the Media Library image titled "Homepage — Hero Day", then the bundled Park Valley photograph.')
                ->columnSpanFull(),
            $this->mediaPicker('night_media_id', 'Night photograph')
                ->helperText('Optional. When set, the day and night photographs crossfade on the BY DAY / BY NIGHT tabs. When empty, the dusk filter over the day photograph is used — the Media Library image titled "Homepage — Hero Night" is still honoured as a fallback.')
                ->columnSpanFull(),
            Repeater::make('tips')
                ->label('Hotspot pins')
                ->helperText('The "+" pins on the hero photo. Up to 3 — they sit over specific features of the photo, so more would clutter the fixed hero design.')
                ->schema([
                    TextInput::make('title')
                        ->label('Pin title')
                        ->required()
                        ->maxLength(80),
                    Textarea::make('text')
                        ->label('Pin text')
                        ->required()
                        ->rows(2)
                        ->maxLength(300)
                        ->columnSpanFull(),
                    TextInput::make('x')
                        ->label('Horizontal position %')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->helperText('% from the left of the photo'),
                    TextInput::make('y')
                        ->label('Vertical position %')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->helperText('% from the top of the photo'),
                ])
                ->maxItems(3)
                ->default($this->defaultTips())
                // Filament only applies `default()` to a brand-new form: when an
                // existing block is loaded, the default is skipped and the
                // repeater would open empty, and an untouched save would then
                // store `tips => []` and silently delete the pins. Fill the trio
                // here when the stored row has no `tips` key at all (raw state
                // null); an explicitly emptied repeater (raw state []) stays
                // empty. This replaces the repeater's own hydration hook, so it
                // must call `hydrateItems()` itself.
                ->afterStateHydrated(static function (Repeater $component): void {
                    if ($component->getRawState() === null) {
                        $component->state($component->getDefaultState());
                    }

                    $component->hydrateItems();
                })
                ->columnSpanFull(),
            Placeholder::make('note')
                ->label('Fixed brand hero')
                ->content('Headline, Bangladesh script, day/night tabs, hotspot cards and the Explore button are fixed brand elements — they are not editable here. Night is a dusk filter over the day photograph unless a night photograph is picked (or a Media Library image titled "Homepage — Hero Night" exists).')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $ids = [];

        foreach (['background_media_id', 'night_media_id'] as $key) {
            $id = $config[$key] ?? null;

            if ($id !== null) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    public function summary(array $config): ?string
    {
        return 'BORAK REAL ESTATE — ERA pinned hero';
    }

    /**
     * The three hotspot pins as they ship: the template copy, positions
     * in percent. Kept here so the editor, the form and the render all
     * read the same trio; the blade keeps its own copy only as the
     * fallback for rows saved before the repeater existed.
     */
    private function defaultTips(): array
    {
        return [
            ['id' => 'crafted', 'x' => 68, 'y' => 46, 'title' => 'Crafted to Endure', 'text' => 'Super structures engineered to the Bangladesh National Building Code, with high thermal and sound insulation — architecture that ages beautifully over time.'],
            ['id' => 'light', 'x' => 33, 'y' => 60, 'title' => 'Light & Flow', 'text' => 'Rooftop pools, gardens and expansive openings maximise natural light while creating a seamless indoor–outdoor lifestyle.'],
            ['id' => 'sanctuary', 'x' => 52, 'y' => 78, 'title' => 'Your Private Sanctuary', 'text' => 'Almost 50% open space for green and water bodies — making each Borak address feel closer to a group of private homes than a standard building.'],
        ];
    }
}

