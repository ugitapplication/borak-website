<?php

namespace App\Filament\RichEditor\Plugins;

use App\Filament\RichEditor\MediaPicker\MediaPickerAction;
use App\Filament\RichEditor\Plugins\TipTapExtensions\DataMediaIdExtension;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\HasToolbarButtons;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Icons\Heroicon;
use Tiptap\Core\Extension;

/**
 * Carries the stable media identifier (`data-media-id`) through the RichEditor
 * and provides the Media Library picker toolbar button.
 *
 * The picker only inserts existing public images. Reference synchronization
 * between Page content and the Media Library is deliberately out of scope for
 * this phase.
 */
final class MediaImagePlugin implements RichContentPlugin, HasToolbarButtons
{
    public static function make(): self
    {
        return app(self::class);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [app(DataMediaIdExtension::class)];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [FilamentAsset::getScriptSrc('borak-media-image', 'borak/cms')];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('mediaPicker')
                ->label('Insert image')
                ->icon(Heroicon::OutlinedPhoto)
                ->action(),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [MediaPickerAction::make()];
    }

    /**
     * The toolbar button is hidden from users who cannot browse the library.
     * This is a usability measure only; MediaPickerAction enforces the same
     * permission on the server when the modal is mounted and when it runs.
     *
     * @return array<string | array<string>>
     */
    public function getEnabledToolbarButtons(): array
    {
        return auth()->user()?->can(Permissions::MEDIA_VIEW)
            ? [['mediaPicker']]
            : [];
    }

    /**
     * @return array<string>
     */
    public function getDisabledToolbarButtons(): array
    {
        return [];
    }
}
