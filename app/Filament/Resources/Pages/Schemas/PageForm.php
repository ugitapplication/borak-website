<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Page;
use App\Models\User;
use App\Rules\ValidPageSlug;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
        $record = $schema->getRecord();
        $isHomepageRecord = $record instanceof Page && $record->isHomepage();

        // A new homepage is identified by its prefilled slug before the record
        // exists, so visibility and guidance follow the slug while editing.
        $isHomepage = fn (Get $get): bool => $isHomepageRecord
            || $get('slug') === Page::homeSlug();

        return $schema
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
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
                            ->disabled($isHomepageRecord)
                            ->dehydrated()
                            ->live(onBlur: true)
                            ->helperText(fn (Get $get): string => match (true) {
                                blank($get('slug')) => 'The public URL will appear here.',
                                $get('slug') === Page::homeSlug() => 'Public URL: '.url('/').' (site homepage; /home is not used).',
                                default => 'Public URL: '.url('/'.$get('slug')),
                            }),
                        Select::make('content_type')
                            ->label('Composition mode')
                            ->options([
                                Page::CONTENT_TYPE_HTML => 'Rich text',
                                Page::CONTENT_TYPE_BLOCKS => 'Page Builder',
                            ])
                            ->default(Page::CONTENT_TYPE_HTML)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText('Switching modes never deletes the other mode’s content — both are kept.')
                            ->columnSpanFull(),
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
                            ->helperText('Page body (rich text mode).')
                            ->visible(fn (Get $get): bool => self::isHtmlMode($get))
                            ->dehydrated(fn (Get $get): bool => self::isHtmlMode($get))
                            ->columnSpanFull(),
                        Builder::make('blocks')
                            ->label('Blocks')
                            ->blocks(self::blockComponents())
                            ->collapsible()
                            ->cloneable()
                            ->maxItems(50)
                            ->addActionLabel('Add block')
                            ->helperText(fn (Get $get): ?string => $isHomepage($get)
                                ? 'Place the Hero block first — it provides the homepage’s main heading. Statistics are entered manually and must be verified. Project Grid only shows currently published projects, and the media picker lists public library images only.'
                                : null)
                            ->deleteAction(fn (Action $action) => $action->requiresConfirmation())
                            ->visible(fn (Get $get): bool => self::isBlocksMode($get))
                            ->dehydrated(fn (Get $get): bool => self::isBlocksMode($get))
                            ->columnSpanFull(),
                        Placeholder::make('blocks_empty_hint')
                            ->hiddenLabel()
                            ->content('No blocks yet. Use “Add block” to start building this page.')
                            ->visible(fn (Get $get): bool => self::isBlocksMode($get)
                                && count((array) ($get('blocks') ?? [])) === 0)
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
                            ->required(fn (Get $get): bool => ! $isHomepage($get))
                            ->native(false)
                            ->visible(fn (Get $get): bool => ! $isHomepage($get))
                            ->dehydrated(fn (Get $get): bool => ! $isHomepage($get))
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
                                'Falls back to the excerpt. Recommended: up to 160 characters. Fill this in before launch — every published page needs its own description; an empty field falls back to the site tagline, which is not unique to this page.',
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

    private static function isHtmlMode(Get $get): bool
    {
        return ($get('content_type') ?? Page::CONTENT_TYPE_HTML) !== Page::CONTENT_TYPE_BLOCKS;
    }

    private static function isBlocksMode(Get $get): bool
    {
        return ($get('content_type') ?? Page::CONTENT_TYPE_HTML) === Page::CONTENT_TYPE_BLOCKS;
    }

    /**
     * Build the native Filament Builder block definitions from the registry.
     * Each block carries its administrative label/visibility toggles, then
     * the schema the registry defines — no type conditionals anywhere.
     *
     * @return array<int, BuilderBlock>
     */
    private static function blockComponents(): array
    {
        $components = [];

        foreach (app(BlockRegistry::class)->all() as $definition) {
            $schema = [
                Hidden::make('_key')
                    ->default(fn (): string => (string) Str::uuid()),
                TextInput::make('_label')
                    ->label('Administrative label')
                    ->placeholder('Optional — helps you find this block')
                    ->maxLength(80)
                    ->columnSpan(2),
                Toggle::make('_enabled')
                    ->label('Visible on the page')
                    ->default(true)
                    ->inline(false)
                    ->columnSpan(1),
            ];

            $components[] = BuilderBlock::make($definition->type())
                ->label(fn (?array $state): string => self::blockLabel($definition, $state))
                ->icon($definition->icon())
                ->schema(array_merge($schema, $definition->formSchema()))
                ->columns(3);
        }

        return $components;
    }

    /**
     * Item header label: the administrative label when set, otherwise the
     * block type with its summary (e.g. "Hero — Our first development").
     *
     * @param  array<string, mixed>|null  $state
     */
    private static function blockLabel(Block $definition, ?array $state): string
    {
        $administrative = trim((string) (($state['_label'] ?? '') ?: ''));

        if ($administrative !== '') {
            return $administrative;
        }

        $summary = $definition->summary($state ?? []);

        return $summary !== null
            ? $definition->label().' — '.$summary
            : $definition->label();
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
