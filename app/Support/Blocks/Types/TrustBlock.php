<?php

namespace App\Support\Blocks\Types;

use App\Models\Person;
use App\Support\Blocks\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Trust accordion + single leader — ERA reference design (Phase 3 of
 * the ERA homepage port).
 *
 * Cream section. Eyebrow ("A place to live — to return year after
 * year", the ERA tagline), a thin vertical divider, then the
 * accordion: large navy serif titles in capitals, centred, each with
 * a thin "+" that rotates to "×" when open, separated by hairline
 * dividers. All rows start closed; only one opens at a time.
 *
 * CMS-driven: the editor adds, removes and reorders the accordion
 * items in the repeater below, so the section works with 1 to 6
 * items. Below the accordion sits ONE featured leader (the Founder &
 * Managing Director on seeded homepages) in the Quote section's
 * premium dark-navy design — a large serif quote, a short
 * description, and the leader's large photo (the standalone Quote
 * section retired 2026-12-06 because it duplicated this leader).
 * The quote and description are CMS-driven fields below; the long
 * leader message is never rendered inline — only a short excerpt
 * plus a "View full message" overlay. There is NO board grid and NO
 * Chairperson here, and a person's stored quote is never rendered:
 * the Chairperson's stored quote contains the unverified "Do good
 * and do well" line, which must not ship.
 *
 * The accordion copy is the company's own verified seed copy. The
 * RAJUK item makes no blanket company claim — approval is per
 * project, and the item says so; it still needs Sales / Company
 * Secretary verification (port plan §5 Q3). The Sales & Marketing
 * item carries NO phone numbers or email — verified contact details
 * do not exist yet, and Sales must supply them.
 */
final class TrustBlock extends Block
{
    public function type(): string
    {
        return 'trust';
    }

    public function label(): string
    {
        return 'Trust & Leader — ERA';
    }

    public function category(): string
    {
        return 'Layout';
    }

    public function description(): string
    {
        return 'ERA trust accordion (reference design) with one featured leader below it. Add, remove and reorder the accordion items — the section works with 1 to 6 items.';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedShieldCheck;
    }

    public function defaultConfig(): array
    {
        return [
            'eyebrow' => 'A place to live — to return year after year',
            'items' => self::defaultItems(),
            'leader_person_id' => null,
            'leader_quote' => self::defaultLeaderQuote(),
            'leader_description' => self::defaultLeaderDescription(),
            'leader_message' => null,
            'note' => null,
        ];
    }

    /**
     * The leader's large serif quote in the dark-navy leader block
     * (the retired Quote section's premium design). The verified
     * company line — CMS-driven, never hardcoded in the blade.
     */
    public static function defaultLeaderQuote(): string
    {
        return 'Exceeding today’s blueprint is our passion.';
    }

    /**
     * The leader's short description under the quote (the retired
     * Quote section's introduction). CMS-driven, never hardcoded
     * in the blade.
     */
    public static function defaultLeaderDescription(): string
    {
        return 'Setting trends, shaping new standards of lifestyle in real estate development in Bangladesh since 1991.';
    }

    /**
     * The four trust items (the company's own verified seed copy).
     * Used as the block default and as the render fallback when a
     * stored block has no items configured.
     *
     * @return array<int, array<string, string>>
     */
    public static function defaultItems(): array
    {
        return [
            [
                'title' => 'Developer',
                'text' => 'Borak Real Estate Limited — incorporated in Bangladesh on 18 August 1991. A concern of the Unique Group, one of the largest and foremost diversified business entities in the country.',
            ],
            [
                'title' => 'Sales & Marketing',
                'text' => 'Our sales team handles availability, payment plans and site visits. Send an enquiry through the contact page and the team will help you find the right home.',
            ],
            [
                'title' => 'RAJUK approved',
                'text' => 'RAJUK approval is granted per project, not to the company as a whole. Each project page shows its own approval reference where one exists, and full documentation is available from the sales office on request.',
            ],
            [
                'title' => 'Since 1991',
                'text' => 'Three decades of landmarks: from the 20-storied Unique Trade Centre — the country’s first intelligent commercial complex with multi-level basements — to the 23-storied Westin Dhaka, the first self-owned real five-star hotel in Bangladesh.',
            ],
        ];
    }

    /**
     * The Founder & Managing Director (Mr Mohd Noor Ali) — the
     * default leader for seeded homepages. Looked up by name, then
     * by slug prefix (duplicate Person rows exist from earlier
     * seeders, so the first published match wins). Returns null when
     * no such person is published.
     */
    public static function founderManagingDirectorId(): ?int
    {
        $id = Person::query()
            ->published()
            ->where('name', 'Mr Mohd Noor Ali')
            ->orderBy('id')
            ->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $id = Person::query()
            ->published()
            ->where('slug', 'like', 'mr-mohd-noor-ali%')
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public function rules(): array
    {
        return [
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:6'],
            'items.*' => ['array:title,text'],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.text' => ['required', 'string', 'max:500'],
            'leader_person_id' => ['nullable', 'integer'],
            'leader_quote' => ['nullable', 'string', 'max:500'],
            'leader_description' => ['nullable', 'string', 'max:500'],
            'leader_message' => ['nullable', 'string', 'max:1000'],
            // Legacy key from the pre-CMS shape (the block only carried
            // a note). Existing rows still store it; the renderer merges
            // defaults then rejects unknown keys, so dropping it here
            // would make every already-seeded Trust section vanish
            // until the seeder backfill runs. The seeder replaces the
            // whole config on those rows; the blade ignores this key.
            'note' => ['nullable', 'string'],
        ];
    }

    public function formSchema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Small line above the section, shown in capitals — the ERA tagline is “A place to live — to return year after year”. Replace it with Borak’s own wording when it is approved.')
                ->maxLength(120)
                ->columnSpanFull(),
            Repeater::make('items')
                ->label('Trust items')
                ->helperText('Each item is one row in the accordion. Add, remove and drag to reorder — only one row opens at a time, and all rows start closed.')
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->helperText('Shown as a large navy serif headline, for example “Developer”.')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('text')
                        ->label('Text')
                        ->helperText('Shown when the row opens. Keep it to a sentence or two.')
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->defaultItems(0)
                ->minItems(1)
                ->maxItems(6)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => filled($state['title'] ?? null) ? $state['title'] : null)
                ->columnSpanFull(),
            Select::make('leader_person_id')
                ->label('Featured leader')
                ->options(fn (): array => Person::query()
                    ->ordered()
                    ->pluck('name', 'id')
                    ->all())
                ->placeholder('Choose a leader')
                ->helperText('One leader shown below the accordion — portrait, name and their admin-entered position. Seeded homepages start with the Founder & Managing Director. Leave empty to hide the leader.')
                ->columnSpanFull(),
            Textarea::make('leader_quote')
                ->label('Leader quote')
                ->default(self::defaultLeaderQuote())
                ->helperText('The large serif quote in the dark-navy leader block — the verified company line. Shown in large white serif type.')
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
            Textarea::make('leader_description')
                ->label('Leader description')
                ->default(self::defaultLeaderDescription())
                ->helperText('The short introduction under the quote in the dark-navy leader block.')
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
            Textarea::make('leader_message')
                ->label('Leader message (optional)')
                ->helperText('The leader’s full message (for example the Managing Director’s letter). It is never shown in full on the homepage — only a short excerpt plus a “View full message” button that opens the whole message. Leave empty to show no message at all.')
                ->rows(3)
                ->maxLength(1000)
                ->columnSpanFull(),
        ];
    }

    public function summary(array $config): ?string
    {
        $eyebrow = trim((string) ($config['eyebrow'] ?? ''));

        if ($eyebrow !== '') {
            return $eyebrow;
        }

        $count = count((array) ($config['items'] ?? []));

        return $count > 0 ? $count.' trust item'.($count === 1 ? '' : 's') : null;
    }
}
