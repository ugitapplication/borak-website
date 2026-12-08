<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 6 (Demo match) of the Pages create/edit rebuild: the editor looks
 * like the approved demo — status card with dot and one button, compact
 * section cards with the visibility switch on the card, dashed Add
 * button, pill topbar actions, Details / Search & sharing / Publishing
 * rail. Behaviour is unchanged; these tests pin the demo hooks in the
 * rendered markup so a regression back to stock Filament shows up here.
 */
class Phase6DemoMatchTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_draft_status_card_is_amber_with_dot_and_one_sentence(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create();

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        // Class names also occur in the injected stylesheet, so match
        // the rendered markup, not the bare names.
        $this->assertMatchesRegularExpression('/class="[^"]*borak-status-card[^"]*"/', $html);
        $this->assertStringContainsString('<div class="borak-status borak-status--warn">', $html);
        $this->assertStringContainsString('<span class="borak-status-dot"></span>', $html);
        $this->assertStringContainsString('Draft — Only you can see this page.', $html);
        $this->assertMatchesRegularExpression('/>\\s*Publish\\s*</', $html);
        $this->assertStringNotContainsString('<p class="font-semibold">Draft</p>', $html);
    }

    public function test_published_status_card_is_green_with_one_sentence(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->published()->create(['published_at' => now()->subHour()]);

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertMatchesRegularExpression('/class="[^"]*borak-status-card[^"]*"/', $html);
        $this->assertStringNotContainsString('<div class="borak-status borak-status--warn">', $html);
        $this->assertStringContainsString('<div class="borak-status">', $html);
        $this->assertStringContainsString('Published — Live since', $html);
    }

    public function test_add_section_button_is_dashed_and_labelled(): void
    {
        $page = $this->blocksPage();

        $html = html_entity_decode($this->editPageHtml($page, $this->userWithRole(Roles::ADMINISTRATOR)), ENT_QUOTES);

        $this->assertMatchesRegularExpression('/class="[^"]*borak-add-section[^"]*"/', $html);
        $this->assertStringContainsString('+ Add a section', $html);
    }

    public function test_visibility_switch_is_on_the_card_not_in_section_settings(): void
    {
        $page = $this->blocksPage();

        $html = html_entity_decode($this->editPageHtml($page, $this->userWithRole(Roles::ADMINISTRATOR)), ENT_QUOTES);

        $this->assertStringContainsString('Hide section', $html);
        $this->assertStringNotContainsString('Visible on the page', $html);
    }

    public function test_topbar_actions_are_pills_and_rail_matches_demo(): void
    {
        $page = $this->blocksPage();

        $html = html_entity_decode($this->editPageHtml($page, $this->userWithRole(Roles::ADMINISTRATOR)), ENT_QUOTES);

        $this->assertMatchesRegularExpression('/class="[^"]*borak-pill-btn[^"]*"/', $html);
        $this->assertStringContainsString('What is on the page', $html);
        $this->assertStringContainsString('Details', $html);
        $this->assertStringContainsString('Search & sharing', $html);
        $this->assertStringContainsString('Publishing', $html);
        $this->assertMatchesRegularExpression('/class="[^"]*borak-page-editor[^"]*"/', $html);
    }

    public function test_section_cards_start_collapsed(): void
    {
        $page = $this->blocksPage();

        $html = $this->editPageHtml($page, $this->userWithRole(Roles::ADMINISTRATOR));

        // The item Alpine state is rendered with collapse on. The quotes
        // in the x-data JSON are unicode escapes in the raw markup.
        $this->assertStringContainsString('isCollapsed\\u0022:true', $html);
    }

    public function test_hidden_section_card_says_hidden_even_with_admin_name(): void
    {
        $page = Page::factory()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        PageBlock::create([
            'page_id' => $page->id,
            'block_type' => 'hero',
            'sort_order' => 0,
            'config' => [],
            'label' => 'Hero',
            'is_enabled' => false,
        ]);

        $html = html_entity_decode($this->editPageHtml($page, $this->userWithRole(Roles::ADMINISTRATOR)), ENT_QUOTES);

        // The admin name used to return early, before the hidden suffix
        // was appended, so a hidden section looked identical to a
        // visible one.
        $this->assertStringContainsString('Hero · Hidden', $html);
        $this->assertStringContainsString('Show section', $html);
    }

    private function blocksPage(): Page
    {
        $page = Page::factory()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        PageBlock::create([
            'page_id' => $page->id,
            'block_type' => 'hero',
            'sort_order' => 0,
            'config' => [],
            'label' => null,
            'is_enabled' => true,
        ]);

        return $page;
    }

    private function editPageHtml(Page $page, mixed $actor): string
    {
        $this->actingAs($actor);

        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();
    }
}
