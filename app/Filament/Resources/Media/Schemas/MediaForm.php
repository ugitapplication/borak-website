<?php

namespace App\Filament\Resources\Media\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        $acceptedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
        $maxKilobytes = (int) ceil(config('media.max_file_size', 10 * 1024 * 1024) / 1024);

        return $schema
            ->components([
                Section::make('File')
                    ->description('Files are stored securely and served according to their visibility.')
                    ->schema([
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
