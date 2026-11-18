<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Models\User;
use App\Rules\ValidPageSlug;
use App\Support\Permissions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Content')
                    ->description('The page title, public address, and body content.')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                // Only seed the slug while it is still empty, so a
                                // manually edited address is never overwritten.
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->rule(new ValidPageSlug)
                            ->live(onBlur: true)
                            ->helperText(fn (Get $get): string => match (true) {
                                blank($get('slug')) => 'The public URL will appear here.',
                                $get('slug') === config('pages.home_slug') => 'Public URL: '.url('/').' (site homepage; /home is not used).',
                                default => 'Public URL: '.url('/'.$get('slug')),
                            }),
                        Textarea::make('excerpt')
                            ->rows(3)
                            ->maxLength(500)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('excerpt'),
                                500,
                                'Short summary used in listings and search results.',
                            ))
                            ->columnSpanFull(),
                        RichEditor::make('content')
                            ->fileAttachments(false)
                            ->plugins([MediaImagePlugin::make()])
                            ->helperText('Page body. Files and media are added in a later phase.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Publishing')
                    ->description('Drafts stay private. Scheduled pages go live automatically at the chosen time. Publishing makes the page available at its public URL.')
                    ->schema([
                        Select::make('status')
                            ->options(fn (): array => self::publishOptions())
                            ->default(PageStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (): string => self::canPublish()
                                ? 'Publish only when the page is complete, or schedule it for later.'
                                : 'You can save drafts. A user with publish permission must publish or schedule the page.'),
                        DateTimePicker::make('scheduled_for')
                            ->label('Publish at')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('d M Y, H:i')
                            ->required(fn (Get $get): bool => $get('status') === PageStatus::Scheduled->value)
                            ->visible(fn (Get $get): bool => $get('status') === PageStatus::Scheduled->value)
                            ->helperText('Entered in '.config('publishing.timezone').' and must be in the future.'),
                        Select::make('template')
                            ->options(config('pages.templates', []))
                            ->default(config('pages.default_template', 'default'))
                            ->required()
                            ->native(false)
                            ->helperText('Controls the public rendering layout.'),
                    ])
                    ->columns(2),
                Section::make('SEO')
                    ->description('Optional metadata used by search engines and social previews.')
                    ->schema([
                        TextInput::make('meta_title')
                            ->maxLength(60)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('meta_title'),
                                60,
                                'Falls back to the page title. Recommended: up to 60 characters.',
                            )),
                        TextInput::make('meta_description')
                            ->maxLength(320)
                            ->live(debounce: 400)
                            ->helperText(fn (Get $get): string => self::characterGuidance(
                                $get('meta_description'),
                                160,
                                'Falls back to the excerpt. Recommended: up to 160 characters.',
                            )),
                        TextInput::make('canonical_url')
                            ->label('Canonical URL')
                            ->url()
                            ->maxLength(255)
                            ->helperText('Leave blank to use the page public URL.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function publishOptions(): array
    {
        if (self::canPublish()) {
            return PageStatus::options();
        }

        return [PageStatus::Draft->value => PageStatus::Draft->label()];
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PAGES_PUBLISH);
    }

    private static function characterGuidance(mixed $value, int $recommended, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.' characters)';
    }
}
