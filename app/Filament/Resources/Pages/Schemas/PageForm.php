<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Filament\Blocks\Components\MediaPickerField;
use App\Filament\RichEditor\Plugins\MediaImagePlugin;
use App\Filament\Schemas\PublicationPanel;
use App\Models\Page;
use App\Models\User;
use App\Rules\ValidPageSlug;
use App\Rules\ValidPublicImage;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();
        $isHomepageRecord = $record instanceof Page && $record->isHomepage();

        // The legal pages (privacy, terms, cookies, accessibility) are CMS
        // pages whose address is reserved by the system. Their content stays
        // editable, but the address is fixed: the route serves exactly that
        // slug, so letting an author rename it would break the page.
        $isSystemPage = $record instanceof Page && Page::isReservedSlug($record->slug);
        $currentSlug = $record instanceof Page ? $record->slug : null;

        // A new homepage is identified by its prefilled slug before the record
        // exists, so visibility and guidance follow the slug while editing.
        $isHomepage = fn (Get $get): bool => $isHomepageRecord
            || $get('slug') === Page::homeSlug();

        // The edit form, shared by the Edit tab. On create there is no
        // record and no preview, so the form renders without tabs.
        //
        // The editor grid: the page itself on the left, the Details /
        // Search & sharing / Publishing rail on the right — the demo
        // layout. The grid carries the demo-match scope class, so the
        // editor styles touch this form only. The bottom padding is
        // breathing room above the sticky save bar, so the last field
        // can always be scrolled fully into view.
        $editComponents = [
            ...($record !== null ? [PublicationPanel::section($record)] : []),
            Grid::make(3)
                ->columnSpanFull()
                ->extraAttributes(['class' => 'borak-page-editor pb-24'])
                ->schema([
                    Section::make('What is on the page')
                        ->columnSpan(2)
                        ->extraAttributes(['class' => 'borak-panel'])
                        ->schema([
                            // Asked once, at creation: "What kind of page is
                            // this?" On edit the mode is never a dropdown again —
                            // it is a small tag, and the value travels through a
                            // hidden field so the save keeps the page's kind.
                            ...($record === null ? [
                                Select::make('content_type')
                                    ->label('What kind of page is this?')
                                    ->options([
                                        Page::CONTENT_TYPE_HTML => 'A simple text page',
                                        Page::CONTENT_TYPE_BLOCKS => 'A designed page with sections',
                                    ])
                                    ->default(Page::CONTENT_TYPE_HTML)
                                    ->required()
                                    ->native(false)
                                    ->live()
                                    ->helperText('Choose once — after the page is created, this stays as it is.')
                                    ->columnSpanFull(),
                            ] : [
                                Hidden::make('content_type')
                                    ->dehydrated(fn (): bool => ! $isHomepageRecord),
                                Placeholder::make('content_type_tag')
                                    ->label('Page kind')
                                    ->content(fn (Get $get): HtmlString => new HtmlString(
                                        '<span style="display: inline-flex; align-items: center; border-radius: 9999px; background-color: rgb(245 245 244); padding: 0.125rem 0.625rem; font-size: 0.75rem; font-weight: 500; color: rgb(68 64 60);">'.e(self::contentTypeTag($get('content_type'))).'</span>',
                                    ))
                                    ->columnSpanFull(),
                            ]),
                            RichEditor::make('content')
                                ->fileAttachments(false)
                                ->plugins([MediaImagePlugin::make()])
                                ->helperText('The main text of this page. The page title is already printed above it, so start with your first section heading (Heading 2) — a Heading 1 here would repeat the title. Headings also build the “On this page” menu for long pages.')
                                ->visible(fn (Get $get): bool => self::isHtmlMode($get))
                                ->dehydrated(fn (Get $get): bool => self::isHtmlMode($get))
                                ->columnSpanFull(),
                            Builder::make('blocks')
                                ->hiddenLabel()
                                ->blocks(self::blockComponents())
                                ->searchable()
                                ->searchPrompt('Type to find a section…')
                                ->blockIcons()
                                ->blockPickerColumns(1)
                                ->blockPickerWidth(Width::Large)
                                ->collapsible()
                                // Compact cards, like the demo: every section
                                // starts collapsed, and a newly added section
                                // opens expanded (the add action resets this).
                                ->collapsed()
                                ->cloneable()
                                ->maxItems(50)
                                ->reorderableWithDragAndDrop(fn (Get $get): bool => ! $isHomepage($get))
                                ->addActionLabel('+ Add a section')
                                ->addAction(fn (Action $action) => $action->extraAttributes(['class' => 'borak-add-section']))
                                // The visibility switch lives on the card, not in
                                // Section settings: one control, one state
                                // (_enabled), flipped in place. The icon reads the
                                // raw snapshot, never the validated state — a
                                // half-filled draft must still render.
                                ->extraItemActions([
                                    Action::make('toggle_visibility')
                                        ->label(fn (array $arguments, Builder $component): string => self::blockItemEnabled($component->getItemStateSnapshot($arguments['item'])) ? 'Hide section' : 'Show section')
                                        ->icon(fn (array $arguments, Builder $component): Heroicon => self::blockItemEnabled($component->getItemStateSnapshot($arguments['item'])) ? Heroicon::Eye : Heroicon::EyeSlash)
                                        ->action(function (array $arguments, Builder $component): void {
                                            $items = $component->getRawState() ?? [];

                                            if (! array_key_exists($arguments['item'], $items)) {
                                                return;
                                            }

                                            $items[$arguments['item']]['data']['_enabled'] = ! self::blockItemEnabled($items[$arguments['item']]);

                                            $component->rawState($items);

                                            $component->callAfterStateUpdated();

                                            $component->shouldPartiallyRenderAfterActionsCalled() ? $component->partiallyRender() : null;
                                        }),
                                ])
                                ->helperText(fn (Get $get): ?string => $isHomepage($get)
                                    ? 'The homepage order is fixed — turn sections on or off below. Project Grid only shows currently published projects, and the image picker lists public library images only.'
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
                        ->columns(1),
                    Grid::make(1)
                        ->columnSpan(1)
                        ->extraAttributes(['class' => 'borak-page-editor-rail'])
                        ->schema([
                            Section::make('Details')
                                ->description('The page title, web address, and short summary.')
                                ->extraAttributes(['class' => 'borak-panel'])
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
                                    // The web address is locked on edit: changing it breaks
                                    // the current link, and the app creates no redirect
                                    // when it changes, so the edit sits behind an explicit
                                    // "Change address" step with a warning that says so.
                                    Hidden::make('slug_unlocked')
                                        ->default(false)
                                        ->dehydrated(false),
                                    TextInput::make('slug')
                                        ->label('Web address')
                                        ->prefix('/')
                                        ->required()
                                        ->maxLength(255)
                                        ->unique(ignoreRecord: true)
                                        ->rule(new ValidPageSlug($currentSlug))
                                        ->prefixIcon($isSystemPage ? Heroicon::OutlinedLockClosed : null)
                                        ->disabled(fn (Get $get): bool => $record !== null && ! $isHomepageRecord && ($isSystemPage || ! $get('slug_unlocked')))
                                        ->dehydrated()
                                        ->live(onBlur: true)
                                        // A hint action, not a suffix action: affix
                                        // actions render icon-only, and an icon with no
                                        // words is not discoverable. The hint renders as
                                        // visible "Change address" text beside the label.
                                        ->hintAction(
                                            Action::make('change_address')
                                                ->label('Change address')
                                                ->visible(fn (Get $get): bool => $record !== null && ! $isHomepageRecord && ! $isSystemPage && ! $get('slug_unlocked'))
                                                ->action(function (Set $set): void {
                                                    $set('slug_unlocked', true);
                                                }),
                                        )
                                        ->helperText(fn (Get $get): string => match (true) {
                                            $isSystemPage => 'Fixed address — this page is part of the site’s legal pages. You can edit the content, but the address stays at /'.$currentSlug.'.',
                                            $record !== null && ! $isHomepageRecord && $get('slug_unlocked') => 'Changing this breaks the current link — bookmarks, search results and links from other pages will stop working. No redirect is created automatically, so add one under Redirects if the old address was shared anywhere.',
                                            blank($get('slug')) => 'The public URL will appear here.',
                                            $get('slug') === Page::homeSlug() => 'Public URL: '.url('/').' (site homepage; /home is not used).',
                                            $record !== null => 'Public URL: '.url('/'.$get('slug')).' — press Change address to edit it.',
                                            default => 'Public URL: '.url('/'.$get('slug')),
                                        }),
                                    Textarea::make('excerpt')
                                        ->label('Short summary')
                                        ->rows(3)
                                        ->maxLength(500)
                                        ->live(debounce: 400)
                                        ->helperText(fn (Get $get): string => self::characterGuidance(
                                            $get('excerpt'),
                                            500,
                                            'Used in page listings. Keep it to one or two sentences.',
                                        ))
                                        ->columnSpanFull(),
                                ])
                                ->columns(1),
                            Section::make('Search & sharing')
                                ->description('How this page appears in search results and when it is shared.')
                                ->extraAttributes(['class' => 'borak-panel'])
                                ->schema([
                                    TextInput::make('meta_title')
                                        ->label('Search title')
                                        ->maxLength(60)
                                        ->live(debounce: 400)
                                        ->helperText(fn (Get $get): string => self::characterGuidance(
                                            $get('meta_title'),
                                            60,
                                            'Falls back to the page title.',
                                        )),
                                    TextInput::make('meta_description')
                                        ->label('Search description')
                                        ->maxLength(320)
                                        ->live(debounce: 400)
                                        ->helperText(fn (Get $get): string => self::characterGuidance(
                                            $get('meta_description'),
                                            160,
                                            'Falls back to the short summary. Google usually shows about 160 characters.',
                                        )),
                                    // A live Google-result preview: title, address and
                                    // description exactly as a search result would show
                                    // them, updating as the editor types. No new
                                    // dependencies — the fields above are live, so this
                                    // placeholder re-renders with them.
                                    Placeholder::make('search_preview')
                                        ->label('How this page looks in search')
                                        ->content(fn (Get $get): HtmlString => self::searchPreview($get))
                                        ->columnSpanFull(),
                                    TextInput::make('canonical_url')
                                        ->label('Preferred web address (usually leave blank)')
                                        ->url()
                                        ->maxLength(255)
                                        ->helperText('Leave blank to use this page’s web address.')
                                        ->columnSpanFull(),
                                    MediaPickerField::make('og_image_id')
                                        ->label('Share image')
                                        ->helperText('Shown when the page is shared on Facebook, WhatsApp and LinkedIn. Leave blank and the first hero image is used instead, if the page has one.')
                                        ->rule(new ValidPublicImage)
                                        ->columnSpanFull(),
                                ])
                                ->columns(1),
                            Section::make('Publishing')
                                ->description('Who can see this page, and when it goes live.')
                                ->columnSpan(1)
                                ->extraAttributes(['class' => 'borak-panel'])
                                ->schema([
                                    // Status is shown in the status card above and
                                    // changed only by its single action — never by a
                                    // field on this form. The hidden value carries the
                                    // current status through the save, so saving a live
                                    // page keeps it live (as pending edits) and saving
                                    // a draft keeps it a draft.
                                    Hidden::make('status')
                                        ->default(PageStatus::Draft->value)
                                        ->dehydrated(),
                                    DateTimePicker::make('scheduled_for')
                                        ->label('Publish at')
                                        ->seconds(false)
                                        ->native(false)
                                        ->displayFormat('d M Y, H:i')
                                        ->visible(fn (Get $get): bool => self::canPublish() && in_array($get('status'), [PageStatus::Draft->value, PageStatus::Scheduled->value], true))
                                        ->helperText('Optional. Leave blank to publish manually from the status card — choose a time to go live automatically instead. Entered in '.config('publishing.timezone').' and must be in the future.'),
                                    Select::make('template')
                                        ->label('Page layout')
                                        ->options(config('pages.templates', []))
                                        ->default(config('pages.default_template', 'default'))
                                        ->required(fn (Get $get): bool => ! $isHomepage($get))
                                        ->native(false)
                                        ->visible(fn (Get $get): bool => ! $isHomepage($get))
                                        ->dehydrated(fn (Get $get): bool => ! $isHomepage($get))
                                        ->helperText('How the page is laid out on the public site.'),
                                    Toggle::make('requires_review')
                                        ->label('Needs a reviewer’s OK before it can go live')
                                        ->helperText('When on, this page cannot go live until a reviewer approves it.')
                                        ->visible(fn (): bool => self::canApprove()),
                                ])
                                ->columns(1),
                        ]),
                ]),
        ];

        if ($record === null) {
            return $schema
                ->columns(3)
                ->components([
                    View::make('filament.partials.editor-styles')
                        ->columnSpanFull(),
                    ...$editComponents,
                ]);
        }

        // The Filament form editor is the only editor. The React visual
        // editor is its Preview tab — a read-only render of the page
        // exactly as visitors see it, via the draft-aware preview route.
        // Tab switching is client-side only, so switching tabs never loses
        // unsaved form state, and the sticky Save bar stays available on
        // both tabs.
        return $schema
            ->columns(3)
            ->components([
                View::make('filament.partials.editor-styles')
                    ->columnSpanFull(),
                Tabs::make()
                    ->persistTabInQueryString('tab')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Edit')
                            ->key('edit')
                            ->schema([
                                Grid::make(3)->schema($editComponents),
                            ]),
                        Tab::make('Preview')
                            ->key('preview')
                            ->schema([
                                View::make('filament.resources.pages.pages.edit-page-preview')
                                    ->viewData(fn (View $view): array => self::previewTabData($view, $record)),
                            ]),
                    ]),
            ]);
    }

    /**
     * Data for the Preview tab: the read-only embed of the page as
     * visitors see it. Without a nonce the last saved version is shown;
     * after "Preview my unsaved edits" the tab shows the draft snapshot
     * built from the current form state instead.
     *
     * @return array{previewUrl: string, showingUnsaved: bool}
     */
    private static function previewTabData(View $view, Page $record): array
    {
        $nonce = $view->getLivewire()->previewNonce ?? null;

        $parameters = ['page' => $record, 'embed' => 1];

        if (is_string($nonce) && $nonce !== '') {
            $parameters['state'] = $nonce;

            return [
                'previewUrl' => route('admin.pages.preview', $parameters),
                'showingUnsaved' => true,
            ];
        }

        return [
            'previewUrl' => route('admin.pages.preview', $parameters),
            'showingUnsaved' => false,
        ];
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
     * Built from the registry, grouped by the registry categories with a
     * search box on top. Within each group the common blocks come first,
     * then the rest alphabetically — the registry's own order (ERA-specific
     * blocks first) is the reverse of what a new editor needs. No type
     * conditionals anywhere.
     *
     * @return array<string, array<int, BuilderBlock>>
     */
    private static function blockComponents(): array
    {
        $grouped = [];

        foreach (app(BlockRegistry::class)->grouped() as $category => $definitions) {
            $definitions = collect($definitions)
                ->sort(function (Block $a, Block $b) use ($category): int {
                    $priority = self::blockPickerPriorityFor($category, $a->type())
                        <=> self::blockPickerPriorityFor($category, $b->type());

                    return $priority !== 0 ? $priority : $a->label() <=> $b->label();
                })
                ->values()
                ->all();

            $grouped[$category] = array_map(
                fn (Block $definition): BuilderBlock => self::blockComponent($definition, $category),
                $definitions,
            );
        }

        return $grouped;
    }

    private static function blockComponent(Block $definition, string $category): BuilderBlock
    {
        $schema = [
            Hidden::make('_key')
                ->default(fn (): string => (string) Str::uuid()),
            // Visibility lives on the card (the eye action), but it must
            // stay a field: only schema fields survive a save, so without
            // this the toggle would flip the screen and lose on reload.
            Hidden::make('_enabled')
                ->default(true),
            ...$definition->formSchema(),
            // Visibility lives on the card now (the eye action), so
            // Section settings keeps only the admin name.
            Section::make('Section settings')
                ->collapsed()
                ->schema([
                    TextInput::make('_label')
                        ->label('Section name (only you see this)')
                        ->placeholder('e.g. Hero, Company story')
                        ->maxLength(80)
                        ->columnSpan(2),
                ])
                ->columns(3),
        ];

        return BuilderBlock::make($definition->type())
            ->label(fn (?array $state): string => self::blockLabel($definition, $state))
            ->icon($definition->icon())
            // The per-category colour lands on the item element, where
            // the editor styles turn the icon into a colour tile.
            ->extraAttributes([
                'style' => '--borak-block-color: '.self::blockColourForCategory($category),
                'data-borak-block-category' => $category,
            ])
            ->schema($schema)
            ->columns(3);
    }

    /**
     * Picker order within a category: the blocks an editor reaches for
     * most often first, the specialised ones after. Anything not listed
     * here sorts alphabetically after the listed blocks.
     *
     * @return array<string, array<int, string>>
     */
    private static function blockPickerPriority(): array
    {
        return [
            'Content' => ['heading', 'rich_text', 'editorial', 'quote', 'faq', 'list', 'statistics', 'notice', 'leadership_grid', 'timeline', 'feature_list', 'leader_message', 'company_intro', 'icon', 'intro-era', 'about-editorial', 'about-feature-list', 'about-timeline', 'about-leader-message'],
            'Layout' => ['hero', 'hero-era', 'columns', 'section', 'group', 'divider', 'spacer', 'doors', 'reasons', 'trust', 'landmarks', 'architecture', 'amenities', 'interior', 'location', 'masterplan', 'quote-era', 'column'],
            'Media' => ['image', 'gallery', 'video', 'map', 'project_map'],
            'Conversion' => ['cta', 'button', 'button_group', 'enquiry_form'],
            'Projects' => ['project_grid'],
            'Real estate' => ['property_search', 'mortgage_calculator'],
        ];
    }

    private static function blockPickerPriorityFor(string $category, string $type): int
    {
        $position = array_search($type, self::blockPickerPriority()[$category] ?? [], true);

        return $position === false ? PHP_INT_MAX : $position;
    }

    /**
     * Item header label: the administrative label when set, otherwise the
     * block label with an automatic name from its first content field
     * (e.g. "Rich Text — 'A company with a long history…'"), so two
     * sections of the same type are never indistinguishable in the list.
     *
     * @param  array<string, mixed>|null  $state
     */
    private static function blockLabel(Block $definition, ?array $state): string
    {
        $administrative = trim((string) (($state['_label'] ?? '') ?: ''));

        if ($administrative !== '') {
            $label = $administrative;
        } else {
            $summary = $definition->summary($state ?? []);

            $label = $summary !== null
                ? $definition->label()." — '".$summary."'"
                : $definition->label();
        }

        // A hidden section says so on its card: the eye action flips
        // the state, and the card must show which way it is set. This
        // applies to the admin name too — it is the label editors see.
        if (! self::blockItemEnabled($state ?? [])) {
            $label .= ' · Hidden';
        }

        return $label;
    }

    /**
     * Whether a Builder item is visible on the page. Accepts either the
     * item data array (as the label and item-action closures receive it)
     * or the wrapped raw item (as getRawState returns it).
     *
     * @param  array<string, mixed>  $state
     */
    private static function blockItemEnabled(array $state): bool
    {
        $data = $state['data'] ?? $state;

        return (bool) ($data['_enabled'] ?? true);
    }

    /**
     * The card colour for a picker category: the demo palette, one
     * colour per group, so the tile says which group a section belongs
     * to. Presentation only — no block data changes.
     */
    private static function blockColourForCategory(string $category): string
    {
        return match ($category) {
            'Content' => '#0f298f',
            'Layout' => '#0e2856',
            'Media' => '#b07d2b',
            'Conversion' => '#1f6f4a',
            'Projects' => '#5b7db1',
            'Real estate' => '#7c6aa8',
            default => '#0f298f',
        };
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

    private static function contentTypeTag(mixed $contentType): string
    {
        return $contentType === Page::CONTENT_TYPE_BLOCKS
            ? 'A designed page with sections'
            : 'A simple text page';
    }

    /**
     * Over-long values are cut the way Google cuts them, and empty values
     * say so instead of rendering a blank result.
     */
    private static function searchPreview(Get $get): HtmlString
    {
        $title = trim((string) ($get('meta_title') ?? '')) ?: trim((string) ($get('title') ?? ''));
        $description = trim((string) ($get('meta_description') ?? '')) ?: trim((string) ($get('excerpt') ?? ''));
        $slug = trim((string) ($get('slug') ?? ''));

        $url = $slug === '' || $slug === Page::homeSlug()
            ? rtrim(url('/'), '/')
            : url('/'.$slug);

        $titleText = $title !== '' ? mb_strimwidth($title, 0, 60, '…') : 'Untitled page';
        $descriptionText = $description !== ''
            ? mb_strimwidth($description, 0, 160, '…')
            : 'No description yet — add a search description above.';

        return new HtmlString(
            '<div style="font-family: Arial, sans-serif;">'
            .'<div style="font-size: 14px; line-height: 1.3; color: #4d5156;">'.e($url).'</div>'
            .'<div style="font-size: 20px; line-height: 1.3; color: #1a0dab; overflow-wrap: anywhere;">'.e($titleText).'</div>'
            .'<div style="font-size: 14px; line-height: 1.6; color: #4d5156;">'.e($descriptionText).'</div>'
            .'</div>',
        );
    }

    private static function characterGuidance(mixed $value, int $recommended, string $hint): string
    {
        $length = mb_strlen(trim((string) $value));

        return $hint.' ('.$length.'/'.$recommended.' characters)';
    }
}
