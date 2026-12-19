<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\Media;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        $acceptedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
        $maxKilobytes = (int) ceil(config('media.max_file_size', 50 * 1024 * 1024) / 1024);

        return $schema
            ->components([
                Section::make('File')
                    ->description('Files are stored securely and served according to their visibility.')
                    ->schema([
                        Placeholder::make('current_file')
                            ->label('Current file')
                            ->content(fn ($record): ?HtmlString => self::currentFilePreview($record))
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                        FileUpload::make('file')
                            ->label('Media file')
                            ->required()
                            ->acceptedFileTypes($acceptedTypes)
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->helperText('Images: JPEG, PNG, WebP, GIF. Documents: PDF. SVG is not accepted.')
                            ->hiddenOn('edit'),
                        FileUpload::make('replacement_file')
                            ->label('Replace file')
                            ->acceptedFileTypes($acceptedTypes)
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->helperText('Replaces only the stored file. References and metadata are preserved. Must be the same kind of file (image or PDF).')
                            ->hiddenOn('create'),
                    ]),
                Section::make('Details')
                    ->description('Metadata and alt text for accessibility and search.')
                    ->schema([
                        TextInput::make('title')
                            ->maxLength(255)
                            ->placeholder('Optional friendly title'),
                        TextInput::make('alt_text')
                            ->label('Alt text')
                            ->maxLength(255)
                            ->required(static fn (Get $get): bool => self::isImageUpload($get('file')))
                            ->placeholder('Describe the image for screen readers')
                            ->helperText('Required for images: screen readers read this aloud, and search engines use it to understand the image. Describe what the image shows, briefly and honestly — never invent a description. Leave blank for documents (PDFs).'),
                        Textarea::make('description')
                            ->rows(2)
                            ->maxLength(5000),
                        Select::make('visibility')
                            ->options([
                                'public' => 'Public — accessible through the public website storage',
                                'private' => 'Private — only authenticated staff with media.view can access',
                            ])
                            ->default('private')
                            ->required()
                            ->helperText('Visibility controls access only. It does not make files search-engine indexable.'),
                    ]),
            ]);
    }

    /**
     * The file the editor is about to replace, so the edit page shows
     * what is currently stored instead of only an empty upload slot.
     * Public images use the same thumbnail URL as the list. Private
     * images resolve through the authenticated media.file route, which
     * serves the original (the route has no variant support), and only
     * for staff who can view media — everyone else sees the same
     * 'Private' placeholder as the list. Documents show a PDF tile.
     */
    private static function currentFilePreview(mixed $record): ?HtmlString
    {
        if (! $record instanceof Media) {
            return null;
        }

        $meta = implode(' · ', array_filter([
            $record->original_name,
            ($record->width && $record->height) ? $record->width.' × '.$record->height : null,
            $record->formattedSize(),
        ]));

        if ($record->isImage()) {
            $canView = $record->isPublic() || auth()->user()?->can(Permissions::MEDIA_VIEW);

            if ($canView) {
                $url = app(MediaUrlResolver::class)->absoluteUrl($record, 'thumb');

                return new HtmlString(
                    '<div><img src="'.e($url).'" alt="'.e((string) ($record->displayAlt() ?? '')).'" style="display:block;max-width:20rem;max-height:15rem;width:auto;height:auto;border-radius:.375rem;border:1px solid #e4e1dc;object-fit:contain;background:#f3f4f6;">'
                    .'<p style="margin:.5rem 0 0;font-size:.8rem;color:#77706f;">'.e($meta).'</p></div>'
                );
            }

            return new HtmlString(
                '<div><div style="display:flex;align-items:center;justify-content:center;width:20rem;max-width:100%;height:8rem;border-radius:.375rem;border:1px solid #e4e1dc;background:#f3f4f6;color:#77706f;font-weight:700;letter-spacing:.05em;">Private</div>'
                .'<p style="margin:.5rem 0 0;font-size:.8rem;color:#77706f;">'.e($meta).'</p></div>'
            );
        }

        return new HtmlString(
            '<div><div style="display:flex;align-items:center;justify-content:center;width:20rem;max-width:100%;height:8rem;border-radius:.375rem;border:1px solid #e4e1dc;background:#eef1fa;color:#0F298F;font-weight:700;letter-spacing:.05em;">PDF</div>'
            .'<p style="margin:.5rem 0 0;font-size:.8rem;color:#77706f;">'.e($meta).'</p></div>'
        );
    }

    /**
     * Whether the file being uploaded in this form is an image. The alt
     * text field is required only then — a PDF has nothing to describe.
     * The service itself deliberately does not require alt text (tests
     * and programmatic uploads create media without it); enforcement
     * lives here, where a human editor is present to write it.
     */
    private static function isImageUpload(mixed $file): bool
    {
        if (is_object($file) && method_exists($file, 'getMimeType')) {
            return str_starts_with((string) $file->getMimeType(), 'image/');
        }

        return false;
    }
}
