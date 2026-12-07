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
use App\Support\Pages\HomepageSections;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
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
            ->columns(3)
            ->components([
                ...($record !== null ? [PublicationPanel::section($record)] : []),
                Section::make('Content')
                    ->description('The page title, public address, and body content.')
                    ->columnSpan(2)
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
                            // The homepage is always built from sections; the
                            // mode switch is a developer setting that does
                            // not belong in front of the editor here.
                            ->visible(fn (): bool => ! $isHomepageRecord)
                            ->dehydrated(fn (): bool => ! $isHomepageRecord)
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
                            ->label('Sections on this page')
                            ->blocks(self::blockComponents())
                            ->collapsible()
                            ->cloneable()
                            ->maxItems(50)
                            ->addActionLabel('Add a section')
                            ->helperText(fn (Get $get): ?string => $isHomepage($get)
                                ? 'Sections always appear in a fixed order on the homepage: '.HomepageSections::orderLabels().'. Dragging them here does not change that order — use “Visible on the page” on a section to turn it on or off. Project Grid only shows currently published projects, and the image picker lists public library images only.'
                                : 'Each section is a part of the page. Turn a section off to hide it without deleting it.')
                            ->deleteAction(fn (Action $action) => $action->requiresConfirmation())
                            ->visible(fn (Get $get): bool => self::isBlocksMode($get))
                            ->dehydrated(fn (Get $get): bool => self::isBlocksMode($get))
                            ->columnSpanFull(),
                        Placeholder::make('blocks_empty_hint')
                            ->hiddenLabel()
                            ->content('No sections yet. Use “Add a section” to start building this page.')
                            ->visible(fn (Get $get): bool => self::isBlocksMode($get)
                                && count((array) ($get('blocks') ?? [])) === 0)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Publishing')
                    ->description('Who can see this page, and when it goes live.')
                    ->columnSpan(1)
                    ->schema([
                        Radio::make('status')
                            ->label('Status')
                            ->options(fn (?Page $record): array => self::publishOptions($record))
                            ->descriptions([
                                PageStatus::Draft->value => 'Only you can see it. Visitors keep seeing the live page.',
                                PageStatus::Published->value => 'Everyone can see it at the public URL.',
                                PageStatus::Changed->value => 'Live, but your latest edits are not live yet — press Publish changes.',
                                PageStatus::Scheduled->value => 'Goes live automatically at the time you choose below.',
                            ])
                            ->disableOptionWhen(fn (string $value, ?Page $record): bool => ! in_array($value, self::allowedStatuses($record), true))
                            ->default(PageStatus::Draft->value)
                            ->required()
                            ->live()
                            ->helperText(fn (): string => match (true) {
                                $isHomepageRecord => 'The homepage must stay published — it is the front door of the site.',
                                ! self::canPublish() => 'You can save drafts. A user with publish permission must publish or schedule the page.',
                                default => 'Saving never publishes. Drafts and scheduled pages go live from the Publish button at the top.',
                            }),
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
                        Toggle::make('requires_review')
                            ->label('Requires review')
                            ->helperText('When on, this page must be submitted and approved by a reviewer before it can be published. When off, anyone with publish permission publishes it directly.')
                            ->visible(fn (): bool => self::canApprove()),
                    ])
                    ->columns(1),
                Section::make('SEO')
                    ->description('Optional metadata used by search engines and social previews.')
                    ->columnSpanFull()
                    // Breathing room above the sticky save bar, so the last
                    // field can always be scrolled fully into view.
                    ->extraAttributes(['class' => 'pb-24'])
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
     * The statuses the editor may choose. Saving never publishes: the
     * only choosable statuses are Draft and Scheduled, and publishing
     * happens through the Publish action in the header. The current
     * status is always shown (disabled when it cannot be chosen), so the
     * field never renders with nothing selected.
     *
     * @return array<string, string>
     */
    private static function publishOptions(?Page $record = null): array
    {
        $options = self::canPublish()
            ? [
                PageStatus::Draft->value => PageStatus::Draft->label(),
                PageStatus::Scheduled->value => PageStatus::Scheduled->label(),
            ]
            : [PageStatus::Draft->value => PageStatus::Draft->label()];

        if ($record !== null && ! array_key_exists($record->status->value, $options)) {
            $options = [$record->status->value => $record->status->label()] + $options;
        }

        // A Changed record is live: the form may still hold "Published"
        // from before the save that flipped it to Changed. Published must
        // stay a valid option, or the next save (Publish changes saves
        // first) fails validation on the stale value.
        if ($record !== null && $record->status === PageStatus::Changed && ! array_key_exists(PageStatus::Published->value, $options)) {
            $options[PageStatus::Published->value] = PageStatus::Published->label();
        }

        return $options;
    }

    /**
     * The statuses the editor is actually allowed to pick. The current
     * status is always allowed: Filament rejects a form whose saved value
     * is a disabled option, so a live record must be able to save while
     * its status still reads Published or Changed. A live homepage can
     * never be taken down; a homepage that has never been published yet
     * can still be a draft while it is being built. Without publish
     * permission the only move is staying a draft (or keeping the current
     * status).
     *
     * @return array<int, string>
     */
    private static function allowedStatuses(?Page $record): array
    {
        $isHomepageRecord = $record instanceof Page && $record->isHomepage();

        if ($isHomepageRecord && $record !== null && in_array($record->status, [PageStatus::Published, PageStatus::Scheduled, PageStatus::Changed], true)) {
            return self::liveStatuses($record, [$record->status->value]);
        }

        if (self::canPublish()) {
            $allowed = [PageStatus::Draft->value, PageStatus::Scheduled->value];

            if ($record !== null && ! in_array($record->status->value, $allowed, true)) {
                $allowed[] = $record->status->value;
            }

            return self::liveStatuses($record, $allowed);
        }

        if ($record !== null && $record->status !== PageStatus::Draft) {
            return self::liveStatuses($record, [$record->status->value]);
        }

        return [PageStatus::Draft->value];
    }

    /**
     * The statuses a live record's form may hold. A Changed record is
     * live, and its form may still hold "Published" from before the
     * save that flipped it to Changed — Published must stay enabled,
     * or the next save (Publish changes saves first) fails validation
     * on the stale value. Selecting Published for a Changed record just
     * keeps it Changed: saving never publishes.
     *
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    private static function liveStatuses(?Page $record, array $allowed = []): array
    {
        if ($record !== null && $record->status === PageStatus::Changed && ! in_array(PageStatus::Published->value, $allowed, true)) {
            $allowed[] = PageStatus::Published->value;
        }

        return $allowed;
    }

    private static function canPublish(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PAGES_PUBLISH);
    }

    private static function canApprove(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can(Permissions::PAGES_APPROVE);
    }

    private static function characterGuidance(mixed $value, int $recommended, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.' characters)';
    }
}
