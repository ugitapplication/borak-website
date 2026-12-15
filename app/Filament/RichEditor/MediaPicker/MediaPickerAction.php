<?php

namespace App\Filament\RichEditor\MediaPicker;

use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal action that inserts an existing public Media Library image into the
 * RichEditor at the current selection.
 *
 * Authorization is enforced on the server: the action is only mountable by
 * users with `media.view`, and the action callback re-checks the permission.
 * The selected Media ID is re-resolved server-side and must still be a public
 * image; the client never supplies the image URL.
 */
final class MediaPickerAction
{
    public static function make(): Action
    {
        return Action::make('mediaPicker')
            ->label('Insert image')
            ->icon(Heroicon::OutlinedPhoto)
            ->modalHeading('Insert image from Media Library')
            ->modalDescription('Only public images are available. The image is inserted at the cursor.')
            ->modalSubmitActionLabel('Insert image')
            ->modalWidth(Width::Large)
            ->authorize(static fn (): bool => auth()->user()?->can(Permissions::MEDIA_VIEW) ?? false)
            ->schema([
                TableSelect::make('media_id')
                    ->label('Image')
                    ->tableConfiguration(MediaPickerTable::class)
                    ->required()
                    ->live()
                    ->afterStateUpdated(static function (mixed $state, Set $set): void {
                        $set('alt', self::defaultAltFor($state));
                    }),
                TextInput::make('alt')
                    ->label('Alt text')
                    ->maxLength(1000)
                    ->helperText('Describe the image for visitors who cannot see it.'),
            ])
            ->action(static function (array $arguments, array $data, RichEditor $component): void {
                if (! auth()->user()?->can(Permissions::MEDIA_VIEW)) {
                    throw new AuthorizationException('You are not allowed to insert Media Library images.');
                }

                $media = self::resolvePublicImage($data['media_id'] ?? null);

                if (! $media instanceof Media) {
                    Notification::make()
                        ->danger()
                        ->title('That image is not available')
                        ->body('The selected media is missing, private, or not an image.')
                        ->send();

                    return;
                }

                $alt = trim((string) ($data['alt'] ?? ''));

                if ($alt === '') {
                    $alt = self::defaultAlt($media) ?? '';
                }

                $component->runCommands(
                    [
                        EditorCommand::make('insertContent', arguments: [[
                            'type' => 'image',
                            'attrs' => [
                                'src' => app(MediaUrlResolver::class)->url($media, 'medium'),
                                'alt' => $alt !== '' ? $alt : null,
                                'dataMediaId' => (string) $media->getKey(),
                            ],
                        ]]),
                    ],
                    editorSelection: $arguments['editorSelection'] ?? null,
                );
            });
    }

    /**
     * Re-resolve a client-supplied Media ID to a public image record.
     *
     * Returns null for anything else: non-numeric IDs, missing records,
     * private media, documents, and soft-deleted records.
     */
    public static function resolvePublicImage(mixed $mediaId): ?Media
    {
        if (! is_string($mediaId) && ! is_int($mediaId)) {
            return null;
        }

        $mediaId = trim((string) $mediaId);

        if (($mediaId === '') || (! ctype_digit($mediaId))) {
            return null;
        }

        return MediaPickerTable::query()
            ->whereKey((int) $mediaId)
            ->first();
    }

    /**
     * Re-resolve a client-supplied Media ID to a public previewable file:
     * an image, or a PDF. Returns null for anything else: non-numeric
     * IDs, missing records, private media, other document kinds, and
     * soft-deleted records.
     */
    public static function resolvePublicFile(mixed $mediaId): ?Media
    {
        if (! is_string($mediaId) && ! is_int($mediaId)) {
            return null;
        }

        $mediaId = trim((string) $mediaId);

        if (($mediaId === '') || (! ctype_digit($mediaId))) {
            return null;
        }

        return Media::query()
            ->whereKey((int) $mediaId)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->where(function (Builder $query): void {
                $query->where('category', Media::CATEGORY_IMAGE)
                    ->orWhere('mime_type', 'application/pdf');
            })
            ->first();
    }

    /**
     * Default alt text for a public image, if the ID resolves.
     */
    public static function defaultAltFor(mixed $mediaId): ?string
    {
        $media = self::resolvePublicImage($mediaId);

        return $media instanceof Media ? self::defaultAlt($media) : null;
    }

    /**
     * Alt text preference: alt text, then title, then original file name.
     */
    public static function defaultAlt(Media $media): ?string
    {
        foreach ([$media->alt_text, $media->title, $media->original_name] as $candidate) {
            if (filled($candidate)) {
                return (string) $candidate;
            }
        }

        return null;
    }
}
