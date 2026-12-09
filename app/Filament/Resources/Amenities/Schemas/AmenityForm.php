<?php

namespace App\Filament\Resources\Amenities\Schemas;

use App\Filament\Amenities\Components\IconPickerField;
use App\Models\Media;
use App\Support\Amenities\AmenityIcon;
use App\Support\Permissions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AmenityForm
{
    public static function configure(Schema $schema): Schema
    {
        $imageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $maxKilobytes = (int) ceil(config('media.max_file_size', 10 * 1024 * 1024) / 1024);

        return $schema
            ->components([
                Section::make('Amenity')
                    ->description('A reusable facility that can be assigned to any project.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->unique(ignoreRecord: true)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->helperText('Lowercase letters, numbers and single hyphens.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Shows on the public project page under the amenity name. One line is enough — leave it blank and the card shows the name only.')
                            ->columnSpanFull(),
                        IconPickerField::make('icon')
                            ->rules(['nullable', 'string', Rule::in(array_keys(AmenityIcon::options()))])
                            ->columnSpanFull()
                            ->helperText('Optional. Pick a standard icon, or a custom image you already have in the Media Library.'),
                        FileUpload::make('icon_upload')
                            ->label('Upload a new icon image')
                            ->image()
                            ->acceptedFileTypes($imageTypes)
                            ->maxSize($maxKilobytes)
                            ->storeFiles(false)
                            ->imagePreviewHeight('96')
                            ->extraAttributes(['id' => 'amenity-icon-upload'])
                            ->columnSpanFull()
                            ->visible(fn (): bool => auth()->user()?->can(Permissions::MEDIA_UPLOAD) ?? false)
                            ->helperText('Optional. Upload a square JPEG, PNG, WebP or GIF to use instead of the icon above. It is saved as public media when you save this amenity — no need to visit the Media Library first. SVG is not accepted.'),
                        Hidden::make('custom_icon_media_id')
                            ->rules(['nullable', 'integer', Rule::exists('media', 'id')->where('visibility', Media::VISIBILITY_PUBLIC)->where('category', Media::CATEGORY_IMAGE)]),
                        TextInput::make('display_order')
                            ->label('Display order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive amenities stay assigned to projects but are hidden on the public site.'),
                    ])
                    ->columns(2),
            ]);
    }
}
