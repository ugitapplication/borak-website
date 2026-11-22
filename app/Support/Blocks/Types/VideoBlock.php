<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Block;
use App\Support\Blocks\Concerns\HasPublicImageSelect;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Video — an embedded YouTube or Vimeo video. Only those two hosts are
 * allowed; every other URL is rejected at validation. An optional poster
 * image comes from the Media Library.
 */
final class VideoBlock extends Block
{
    use HasPublicImageSelect;

    public function type(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return 'Video';
    }

    public function category(): string
    {
        return 'Media';
    }

    public function description(): string
    {
        return 'An embedded YouTube or Vimeo video with an optional poster image.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedEye;
    }

    public function defaultConfig(): array
    {
        return [
            'url' => '',
            'title' => null,
            'poster_media_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:255', 'regex:#^https?://(www\.)?(youtube\.com/watch\?v=|youtu\.be/|vimeo\.com/)[\w\-]+#'],
            'title' => ['nullable', 'string', 'max:180'],
            'poster_media_id' => ['nullable', 'integer'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('url')
                ->label('Video URL')
                ->helperText('A YouTube watch link, a youtu.be link, or a Vimeo link. Other video hosts are not allowed.')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('title')
                ->label('Video title')
                ->helperText('Optional accessible title for the embedded player.')
                ->maxLength(180)
                ->columnSpanFull(),
            $this->publicImageSelect('poster_media_id', 'Poster image')
                ->helperText('Optional image shown while the video loads.')
                ->columnSpanFull(),
        ];
    }

    public function mediaIds(array $config): array
    {
        $id = $config['poster_media_id'] ?? null;

        return $id !== null ? [(int) $id] : [];
    }

    public function summary(array $config): ?string
    {
        $title = trim((string) ($config['title'] ?? ''));

        if ($title !== '') {
            return $title;
        }

        $url = trim((string) ($config['url'] ?? ''));

        return $url !== '' ? $url : null;
    }
}
