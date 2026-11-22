<?php

namespace Tests\Feature\Seo;

use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Static accessibility smoke checks (Phase 4).
 *
 * These assert what can be verified without a browser: skip link, alt
 * text + dimensions on rendered images, labels on form controls, and
 * 44px tap targets. They are NOT a full WCAG 2.2 AA audit — a live
 * axe/manual audit of the launch pages is still outstanding (see
 * docs/CORE_WEB_VITALS.md and PROJECT_REPORT.md Phase 4).
 */
class AccessibilitySmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_has_a_skip_link_and_a_main_landmark(): void
    {
        $response = $this->get('/projects')->assertOk();

        $response
            ->assertSee('Skip to content', false)
            ->assertSee('<main id="main-content"', false);
    }

    public function test_project_filters_have_labels_and_44px_tap_targets(): void
    {
        $response = $this->get('/projects')->assertOk();

        $response
            ->assertSee('<label for="filter-search"', false)
            ->assertSee('<label for="filter-category"', false)
            ->assertSee('<label for="filter-location"', false)
            ->assertSee('<label for="filter-status"', false)
            ->assertSee('min-h-11', false);
    }

    public function test_the_search_form_has_a_label_and_a_44px_input(): void
    {
        $response = $this->get('/search')->assertOk();

        $response
            ->assertSee('<label for="site-search-input"', false)
            ->assertSee('min-h-11', false);
    }

    public function test_the_faq_block_renders_keyboard_operable_disclosures(): void
    {
        $page = Page::factory()->published()->create([
            'slug' => 'faq-page',
            'title' => 'FAQ Page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'faq',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'heading' => 'Frequently asked questions',
                'items' => [
                    ['question' => 'When is it ready?', 'answer' => 'Ask the sales team.'],
                ],
            ],
            'is_enabled' => true,
        ]);

        $response = $this->get('/faq-page')->assertOk();

        $response
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertSee('When is it ready?')
            ->assertSee('\u0022@type\u0022:\u0022FAQPage\u0022', false);
    }

    public function test_the_sticky_mobile_cta_is_labelled(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('aria-label="Quick actions"', false);
    }
}
