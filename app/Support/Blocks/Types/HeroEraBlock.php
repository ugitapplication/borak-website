<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Icons\Heroicon;

/**
 * Hero — ERA pinned (Phase 2 of the ERA homepage port).
 *
 * A fixed section (HomepageSections, first): the pinned 170vh hero with
 * the "BORAK REAL ESTATE" mask-rise headline, "Dhaka" script, the
 * "A place BY DAY / BY NIGHT to call your own" sub-headline, three
 * hotspot pins and the circular "Explore our projects" button to the
 * projects list. Content lives in code: the headline, script, tabs,
 * hotspot cards and button are brand copy, not editor copy.
 *
 * The day photograph is the only editable field: the block's background
 * image, else the Media Library image titled "Homepage — Hero Day",
 * else the bundled Park Valley photograph. Night is a dusk filter over
 * the day photograph unless a Media Library image titled
 * "Homepage — Hero Night" exists, in which case the two photographs
 * crossfade. The old Direction B `hero` block stays registered for
 * other pages (About, etc.); the homepage registry prefers this type.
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
            'note' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'background_media_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            $this->mediaPicker('background_media_id', 'Day photograph')
                ->helperText('Optional. Falls back to the Media Library image titled "Homepage — Hero Day", then the bundled Park Valley photograph.')
                ->columnSpanFull(),
            Placeholder::make('note')
                ->label('Fixed brand hero')
                ->content('Headline, Dhaka script, day/night tabs, hotspot cards and the Explore button are fixed brand elements — they are not editable here. Night is a dusk filter over the day photograph unless a Media Library image titled "Homepage — Hero Night" exists.')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $id = $config['background_media_id'] ?? null;

        return $id !== null ? [(int) $id] : [];
    }

    public function summary(array $config): ?string
    {
        return 'BORAK REAL ESTATE — ERA pinned hero';
    }
}
