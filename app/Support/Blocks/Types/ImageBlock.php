<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * Image — a single Media Library image with required alt text and an
 * optional caption. The media is stored as an ID, never a URL, and must
 * be a public image at validation time.
 */
final class ImageBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return 'Image';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function description(): string
    {
        return 'A single Media Library image with alt text and an optional caption.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public function defaultConfig(): array
    {
        return [
            'media_id' => null,
            'alt' => '',
            'caption' => null,
            'align' => 'center',
        ];
    }

    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer'],
            'alt' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
        ];
    }

    public function formSchema(): array
    {
        return [
            $this->publicImageSelect('media_id', 'Image')
                ->required()
                ->columnSpanFull(),
            TextInput::make('alt')
                ->label('Alt text')
                ->helperText('Describe the image for screen readers and search engines. Required for every image.')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('caption')
                ->label('Caption')
                ->helperText('Optional short text shown under the image.')
                ->maxLength(255)
                ->columnSpanFull(),
            Select::make('align')
                ->label('Alignment')
                ->options(['left' => 'Left', 'center' => 'Centered', 'right' => 'Right'])
                ->default('center')
                ->native(false)
                ->required(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $id = $config['media_id'] ?? null;

        return $id !== null ? [(int) $id] : [];
    }

    public function summary(array $config): ?string
    {
        $alt = trim((string) ($config['alt'] ?? ''));

        return $alt !== '' ? $alt : null;
    }
}
