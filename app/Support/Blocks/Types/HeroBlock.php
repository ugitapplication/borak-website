<?php

namespace App\Support\Blocks\Types;

use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Hero — full-width statement with eyebrow, heading, supporting copy, an
 * optional background image and up to two calls to action.
 *
 * The first call to action is the primary button; the second is a quiet
 * text link (for example, "For landowners"). An optional spotlight card
 * links one published, ongoing project ("Now selling"); the card is hidden
 * whenever no such project is selected.
 */
final class HeroBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Hero';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'Opening statement with heading, supporting copy, background image, two calls to action and an optional now-selling card.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedWindow;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => null,
            'heading' => 'Add a headline here.',
            'description' => null,
            'background_media_id' => null,
            'cta_label' => null,
            'cta_url' => null,
            'secondary_cta_label' => null,
            'secondary_cta_url' => null,
            'spotlight_project_id' => null,
            'align' => 'left',
        ];
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'heading' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:500'],
            'background_media_id' => ['nullable', 'integer'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'secondary_cta_label' => ['nullable', 'string', 'max:60'],
            'secondary_cta_url' => ['nullable', 'string', 'max:255', 'regex:'.self::publicUrlRegex()],
            'spotlight_project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'align' => ['required', 'string', Rule::in(['left', 'center'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('heading')
                ->required()
                ->maxLength(180)
                ->live(onBlur: true)
                ->columnSpanFull(),
            Textarea::make('description')
                ->rows(3)
                ->maxLength(500)
                ->helperText('Keep it empty for the premium hero: eyebrow, headline and buttons only.')
                ->columnSpanFull(),
            $this->publicImageSelect('background_media_id', 'Background image')
                ->columnSpanFull(),
            TextInput::make('cta_label')
                ->label('Button label')
                ->maxLength(60),
            TextInput::make('cta_url')
                ->label('Button URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
            TextInput::make('secondary_cta_label')
                ->label('Second button label')
                ->maxLength(60)
                ->helperText('Quiet text link beside the button, for example "For landowners".'),
            TextInput::make('secondary_cta_url')
                ->label('Second button URL')
                ->maxLength(255)
                ->helperText('http(s), mailto, tel, or a root-relative path.'),
            Select::make('spotlight_project_id')
                ->label('Now-selling project')
                ->options(fn (): array => Project::query()
                    ->where('publication_status', PublicationStatus::Published)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->native(false)
                ->placeholder('No spotlight card')
                ->helperText('The card only shows when the project is published and ongoing. Leave empty to hide it.')
                ->columnSpanFull(),
            Select::make('align')
                ->label('Alignment')
                ->options(['left' => 'Left', 'center' => 'Centered'])
                ->default('left')
                ->native(false)
                ->required(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $id = $config['background_media_id'] ?? null;

        return $id !== null ? [(int) $id] : [];
    }

    public function summary(array $config): ?string
    {
        $heading = trim((string) ($config['heading'] ?? ''));

        return $heading !== '' ? $heading : null;
    }

    protected function assertSemantics(array $config): void
    {
        foreach ([['cta_label', 'cta_url'], ['secondary_cta_label', 'secondary_cta_url']] as [$labelKey, $urlKey]) {
            $label = trim((string) ($config[$labelKey] ?? ''));
            $url = trim((string) ($config[$urlKey] ?? ''));

            if (($label === '') !== ($url === '')) {
                throw ValidationException::withMessages([
                    self::VALIDATION_KEY => 'A hero call to action needs both a button label and a button URL.',
                ]);
            }
        }
    }
}
