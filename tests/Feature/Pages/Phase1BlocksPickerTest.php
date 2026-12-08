<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\BlockRegistry;
use App\Support\Roles;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 1 (Blocks) of the Pages create/edit rebuild (audit §4.4, §4.9):
 * grouped + searchable picker, plain labels, Section settings disclosure,
 * auto-names for unlabelled sections, no drag handles on the homepage.
 */
class Phase1BlocksPickerTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_picker_labels_are_plain_unique_and_free_of_jargon(): void
    {
        $registry = app(BlockRegistry::class);

        $labels = [];

        foreach ($registry->all() as $type => $block) {
            $label = $block->label();
            $description = $block->description();
            $summary = $block->summary([]);

            $this->assertNotContains($label, $labels, "Duplicate picker label [{$label}] for [{$type}]");
            $labels[] = $label;

            foreach ([$label, $description, $summary ?? ''] as $text) {
                $this->assertStringNotContainsStringIgnoringCase('ERA', $text, "[{$type}] still carries the ERA codename");
                $this->assertStringNotContainsStringIgnoringCase('pinned', $text, "[{$type}] still carries motion jargon");
                $this->assertStringNotContainsStringIgnoringCase('draggable', $text, "[{$type}] still carries motion jargon");
                $this->assertStringNotContainsStringIgnoringCase('parallax', $text, "[{$type}] still carries motion jargon");
                $this->assertStringNotContainsStringIgnoringCase('horizontal scroll', $text, "[{$type}] still carries motion jargon");
            }

            // An empty block's summary must never be a config value.
            if ($summary !== null) {
                $this->assertDoesNotMatchRegularExpression('/\(\d+px\)|\(medium\)|\(none\)|\(check\)|\(\d+ columns?\)/', $summary, "[{$type}] summary is a config value");
            }
        }

        $this->assertCount(49, $labels);
    }

    public function test_the_seven_duplicate_pairs_are_disambiguated_by_purpose(): void
    {
        $registry = app(BlockRegistry::class);

        $expected = [
            'hero' => 'Hero',
            'hero-era' => 'Homepage hero',
            'editorial' => 'Editorial',
            'about-editorial' => 'Story',
            'feature_list' => 'Feature list',
            'about-feature-list' => 'Value panels',
            'timeline' => 'Timeline',
            'about-timeline' => 'Company journey',
            'leader_message' => 'Leader message',
            'about-leader-message' => 'Leader letter',
            'quote' => 'Quote',
            'quote-era' => 'Founder quote',
            'company_intro' => 'Company introduction',
            'intro-era' => 'Company introduction (homepage)',
        ];

        foreach ($expected as $type => $label) {
            $this->assertSame($label, $registry->get($type)->label(), "[{$type}] label");
        }

        $this->assertCount(count($expected), array_unique(array_values($expected)));
    }

    public function test_picker_orders_common_blocks_first_within_each_group(): void
    {
        $method = new ReflectionMethod(PageForm::class, 'blockComponents');
        $method->setAccessible(true);

        /** @var array<string, array<int, BuilderBlock>> $grouped */
        $grouped = $method->invoke(null);

        $this->assertSame(
            ['Content', 'Conversion', 'Layout', 'Media', 'Projects', 'Real estate'],
            array_keys($grouped),
        );

        $types = fn (string $group): array => array_map(
            static fn (BuilderBlock $block): string => $block->getName(),
            $grouped[$group],
        );

        // Common blocks first, specialised ones after.
        $this->assertSame(
            ['heading', 'rich_text', 'editorial', 'quote', 'faq', 'list', 'statistics', 'notice', 'leadership_grid', 'timeline', 'feature_list', 'leader_message', 'company_intro', 'icon', 'intro-era', 'about-editorial', 'about-feature-list', 'about-timeline', 'about-leader-message'],
            $types('Content'),
        );
        $this->assertSame(
            ['hero', 'hero-era', 'columns', 'section', 'group', 'divider', 'spacer', 'doors', 'reasons', 'trust', 'landmarks', 'architecture', 'amenities', 'interior', 'location', 'masterplan', 'quote-era', 'column'],
            $types('Layout'),
        );
        $this->assertSame(['image', 'gallery', 'video', 'map', 'project_map'], $types('Media'));
        $this->assertSame(['cta', 'button', 'button_group', 'enquiry_form'], $types('Conversion'));
        $this->assertSame(['project_grid'], $types('Projects'));
        $this->assertSame(['property_search', 'mortgage_calculator'], $types('Real estate'));

        $this->assertSame(49, collect($grouped)->flatten()->count());
    }

    public function test_normal_page_picker_is_grouped_searchable_and_sections_auto_name(): void
    {
        $page = $this->blocksPage('phase1-normal', [
            ['block_type' => 'rich_text', 'config' => ['content' => '<p>A company with a long history of building homes.</p>']],
            ['block_type' => 'heading', 'config' => ['text' => 'Our story so far']],
        ]);

        $html = html_entity_decode($this->editPageHtml($page), ENT_QUOTES);

        // Grouped + searchable picker.
        $this->assertStringContainsString('Type to find a section…', $html);
        $this->assertStringContainsString('fi-fo-builder-block-picker-group-label', $html);
        $this->assertStringContainsString('>Content<', $html);
        $this->assertStringContainsString('>Layout<', $html);

        // Auto-names from the first content field.
        $this->assertStringContainsString("Rich Text — 'A company with a long history of building homes.'", $html);
        $this->assertStringContainsString("Heading — 'Our story so far'", $html);

        // Section forms start with content: admin fields live in a collapsed
        // "Section settings" disclosure at the bottom.
        $this->assertStringContainsString('Section settings', $html);
        $this->assertStringContainsString('Section name (only you see this)', $html);
        $this->assertStringNotContainsString('Administrative label', $html);

        // Normal pages keep working drag handles.
        $this->assertStringContainsString('x-sortable-handle', $html);
        $this->assertStringNotContainsString('The homepage order is fixed', $html);
    }

    public function test_homepage_has_no_drag_handles_and_states_the_fixed_order(): void
    {
        $page = $this->blocksPage(Page::homeSlug(), [
            ['block_type' => 'rich_text', 'config' => ['content' => '<p>Homepage note.</p>']],
        ]);

        $html = html_entity_decode($this->editPageHtml($page), ENT_QUOTES);

        $this->assertStringContainsString('The homepage order is fixed — turn sections on or off below.', $html);
        $this->assertStringNotContainsString('x-sortable-handle', $html);
    }

    /**
     * @param  array<int, array{block_type: string, config: array<string, mixed>}>  $blocks
     */
    private function blocksPage(string $slug, array $blocks): Page
    {
        $page = Page::factory()->create([
            'slug' => $slug,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        foreach ($blocks as $index => $block) {
            PageBlock::create([
                'page_id' => $page->id,
                'block_type' => $block['block_type'],
                'sort_order' => $index,
                'config' => $block['config'],
                'label' => null,
                'is_enabled' => true,
            ]);
        }

        return $page;
    }

    private function editPageHtml(Page $page): string
    {
        $this->actingAs($this->userWithRole(Roles::EDITOR));

        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();
    }
}
