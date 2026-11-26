<?php

namespace Tests\Feature\Blocks;

use App\Enums\ProjectStatus;
use App\Models\CompanyProfile;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BlockRenderingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $config
     */
    private function makeBlocksPage(array $blockConfigs, array $pageAttributes = []): Page
    {
        $page = Page::factory()->published()->create(array_merge([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ], $pageAttributes));

        foreach (array_values($blockConfigs) as $index => $blockConfig) {
            [$type, $config] = $blockConfig;
            $enabled = $blockConfig[2] ?? true;
            $schemaVersion = $blockConfig[3] ?? 1;

            PageBlock::query()->create([
                'page_id' => $page->id,
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => $schemaVersion ?? 1,
                'config' => $config,
                'is_enabled' => $enabled ?? true,
            ]);
        }

        return $page->refresh();
    }

    public function test_editorial_logo_fit_renders_the_image_whole(): void
    {
        $logo = Media::factory()->public()->create(['alt_text' => 'logo-marker-alt']);

        $page = $this->makeBlocksPage([
            ['editorial', ['eyebrow' => 'Logo Marker', 'heading' => 'Logo heading', 'body' => '<p>Logo copy.</p>', 'media_id' => $logo->id, 'media_fit' => 'contain', 'media_position' => 'left', 'tone' => 'default'], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('object-contain', false)
            ->assertSee('logo-marker-alt');
    }

    public function test_blocks_page_renders_every_v1_block_type(): void
    {
        $image = Media::factory()->public()->create(['alt_text' => 'hero-marker-alt']);
        $project = Project::factory()->published()->create(['name' => 'Blocks Grid Project']);

        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Hero Marker Heading', 'eyebrow' => 'Eyebrow Marker', 'description' => 'Hero body', 'background_media_id' => $image->id, 'cta_label' => 'Enquire now', 'cta_url' => '/contact', 'align' => 'left'], true],
            ['rich_text', ['content' => '<p>Rich text marker paragraph.</p>'], true],
            ['project_grid', ['project_ids' => [$project->id], 'columns' => 3, 'limit' => 6, 'show_excerpt' => true], true],
            ['statistics', ['items' => [['label' => 'Marker stat', 'value' => '99%', 'description' => null]]], true],
            ['cta', ['heading' => 'Marker CTA heading', 'description' => 'CTA copy', 'button_label' => 'Marker button', 'button_url' => '/contact'], true],
            ['gallery', ['images' => [['media_id' => $image->id]], 'columns' => 3, 'aspect' => 'landscape'], true],
            ['timeline', ['heading' => 'Marker Timeline', 'items' => [['year' => '1991', 'title' => 'Marker Milestone', 'description' => 'Marker description']]], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Hero Marker Heading')
            ->assertSeeText('Eyebrow Marker')
            ->assertSeeText('Rich text marker paragraph.')
            ->assertSeeText('Blocks Grid Project')
            ->assertSeeText('Marker stat')
            ->assertSeeText('99%')
            ->assertSeeText('Marker CTA heading')
            ->assertSeeText('Marker button')
            ->assertSeeText('Marker Timeline')
            ->assertSeeText('Marker Milestone')
            ->assertSeeText('1991');
    }

    public function test_timeline_falls_back_to_company_profile_milestones(): void
    {
        CompanyProfile::factory()->create([
            'milestones' => [
                ['year' => '1991', 'title' => 'Profile Milestone', 'description' => 'From the profile.'],
            ],
        ]);

        $page = $this->makeBlocksPage([
            ['timeline', ['heading' => 'Fallback Timeline', 'items' => []], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Fallback Timeline')
            ->assertSeeText('Profile Milestone')
            ->assertSeeText('1991');
    }

    public function test_timeline_renders_nothing_without_any_milestones(): void
    {
        $page = $this->makeBlocksPage([
            ['timeline', ['heading' => 'Empty Timeline', 'items' => []], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSeeText('Empty Timeline');
    }

    public function test_hero_shows_spotlight_card_for_a_published_ongoing_project(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Spotlight Tower',
            'project_status' => ProjectStatus::Ongoing,
        ]);

        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Built for life.', 'spotlight_project_id' => $project->id], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Now selling')
            ->assertSeeText('Spotlight Tower');
    }

    public function test_hero_hides_spotlight_card_for_a_draft_project(): void
    {
        $project = Project::factory()->create([
            'name' => 'Hidden Tower',
            'project_status' => ProjectStatus::Ongoing,
        ]);

        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Built for life.', 'spotlight_project_id' => $project->id], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSeeText('Now selling')
            ->assertDontSeeText('Hidden Tower');
    }

    public function test_hero_first_page_uses_the_transparent_overlay_header(): void
    {
        $image = Media::factory()->public()->create(['alt_text' => 'hero-marker-alt']);

        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Built for life.', 'background_media_id' => $image->id], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('site-header--overlay', false)
            ->assertSee('data-solid="false"', false);
    }

    public function test_hero_without_a_background_image_uses_the_solid_header(): void
    {
        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Built for life.'], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('site-header--sticky', false)
            ->assertDontSee('site-header--overlay', false);
    }

    public function test_unknown_block_type_is_skipped_and_the_page_still_renders(): void
    {
        $page = $this->makeBlocksPage([
            ['does_not_exist', ['heading' => 'Ghost block'], true],
            ['cta', ['heading' => 'Surviving CTA', 'button_label' => 'Go', 'button_url' => '/contact'], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Surviving CTA')
            ->assertDontSeeText('Ghost block');
    }

    public function test_block_with_unsupported_schema_version_is_skipped(): void
    {
        $page = $this->makeBlocksPage([
            ['hero', ['heading' => 'Future version hero'], true, 99],
            ['cta', ['heading' => 'Still renders', 'button_label' => 'Go', 'button_url' => '/contact'], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Still renders')
            ->assertDontSeeText('Future version hero');
    }

    public function test_block_with_invalid_stored_config_is_skipped(): void
    {
        $page = $this->makeBlocksPage([
            ['hero', ['heading' => ''], true], // heading is required
            ['cta', ['heading' => 'Fallback CTA', 'button_label' => 'Go', 'button_url' => '/contact'], true],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Fallback CTA');
    }

    public function test_disabled_blocks_are_not_rendered(): void
    {
        $page = $this->makeBlocksPage([
            ['cta', ['heading' => 'Hidden CTA', 'button_label' => 'Go', 'button_url' => '/contact'], false],
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSeeText('Hidden CTA');
    }

    public function test_project_grid_renders_only_published_projects_in_config_order(): void
    {
        $publishedA = Project::factory()->published()->create(['name' => 'Ordered Alpha']);
        $publishedB = Project::factory()->published()->create(['name' => 'Ordered Bravo']);
        $draft = Project::factory()->create(['name' => 'Hidden Charlie']);

        $page = $this->makeBlocksPage([
            ['project_grid', ['project_ids' => [$publishedB->id, $draft->id, $publishedA->id], 'columns' => 3, 'limit' => 6, 'show_excerpt' => false], true],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeInOrder(['Ordered Bravo', 'Ordered Alpha']);
        $response->assertDontSeeText('Hidden Charlie');
    }

    public function test_project_grid_limit_prefers_config_order(): void
    {
        $first = Project::factory()->published()->create(['name' => 'First Ordered']);
        $second = Project::factory()->published()->create(['name' => 'Second Ordered']);
        $third = Project::factory()->published()->create(['name' => 'Third Dropped']);

        $page = $this->makeBlocksPage([
            ['project_grid', ['project_ids' => [$first->id, $second->id, $third->id], 'columns' => 3, 'limit' => 2, 'show_excerpt' => false], true],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('First Ordered');
        $response->assertSeeText('Second Ordered');
        $response->assertDontSeeText('Third Dropped');
    }

    public function test_blocks_referencing_media_that_became_private_fail_closed(): void
    {
        $media = Media::factory()->public()->create(['alt_text' => 'private-flip-marker']);

        $page = $this->makeBlocksPage([
            ['gallery', ['images' => [['media_id' => $media->id]], 'columns' => 2, 'aspect' => 'square'], true],
            ['cta', ['heading' => 'Survives the flip', 'button_label' => 'Go', 'button_url' => '/contact'], true],
        ]);

        $media->update(['visibility' => Media::VISIBILITY_PRIVATE]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSeeText('private-flip-marker');
        $response->assertSeeText('Survives the flip');
    }

    public function test_stored_scriptable_config_never_reaches_the_response(): void
    {
        // Stored directly (as an attacker with database write access would);
        // the renderer must re-validate and fail closed.
        $page = $this->makeBlocksPage([
            ['cta', ['heading' => 'Raw Config Marker', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)'], true],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSeeText('Raw Config Marker');
        $this->assertStringNotContainsString('javascript:alert(1)', $response->getContent());
    }

    public function test_block_output_escapes_markup_in_author_fields(): void
    {
        $page = $this->makeBlocksPage([
            ['cta', ['heading' => 'A <b>bold</b> move', 'button_label' => 'Go', 'button_url' => '/contact'], true],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $this->assertStringContainsString('A &lt;b&gt;bold&lt;/b&gt; move', $response->getContent());
        $this->assertStringNotContainsString('<b>bold</b> move', $response->getContent());
    }

    public function test_legacy_html_pages_render_through_the_sanitizer(): void
    {
        $page = Page::factory()->published()->create([
            'content' => '<p>Legacy body <strong>kept</strong></p><script>alert(1)</script>',
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Legacy body');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
    }

    public function test_draft_blocks_pages_are_never_publicly_reachable(): void
    {
        $page = Page::factory()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'slug' => 'draft-blocks-page-'.Str::lower(Str::random(6)),
        ]);

        $this->get(route('pages.show', $page->slug))->assertNotFound();
    }

    public function test_scheduled_blocks_pages_are_never_publicly_reachable_before_their_time(): void
    {
        $page = Page::factory()->scheduled()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('pages.show', $page->slug))->assertNotFound();
    }
}
