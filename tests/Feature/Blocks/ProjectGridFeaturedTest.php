<?php

namespace Tests\Feature\Blocks;

use App\Enums\ProjectStatus;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Blocks\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProjectGridFeaturedTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $config
     */
    private function makeGridPage(array $config): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'project_grid',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => $config,
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    public function test_featured_source_renders_published_featured_projects_in_display_order(): void
    {
        $second = Project::factory()->published()->create([
            'name' => 'Featured Second',
            'is_featured' => true,
            'display_order' => 20,
        ]);
        $first = Project::factory()->published()->create([
            'name' => 'Featured First',
            'is_featured' => true,
            'display_order' => 10,
        ]);
        Project::factory()->published()->create([
            'name' => 'Not Featured',
            'is_featured' => false,
        ]);
        Project::factory()->create([
            'name' => 'Featured But Draft',
            'is_featured' => true,
            'display_order' => 5,
        ]);

        $page = $this->makeGridPage([
            'source' => 'featured',
            'limit' => 6,
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeInOrder(['Featured First', 'Featured Second']);
        $response->assertDontSeeText('Not Featured');
        $response->assertDontSeeText('Featured But Draft');
        $this->assertNotNull($second);
        $this->assertNotNull($first);
    }

    public function test_featured_source_renders_heading_and_view_all_link(): void
    {
        Project::factory()->published()->create(['is_featured' => true]);

        $page = $this->makeGridPage([
            'source' => 'featured',
            'eyebrow' => 'Featured projects',
            'heading' => 'Signature developments',
            'limit' => 6,
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Featured projects')
            ->assertSeeText('Signature developments')
            ->assertSeeText('View all projects')
            ->assertSee('/projects', false);
    }

    public function test_featured_source_with_no_featured_projects_renders_nothing(): void
    {
        Project::factory()->published()->create(['is_featured' => false]);

        $page = $this->makeGridPage([
            'source' => 'featured',
            'heading' => 'Signature developments',
            'limit' => 6,
        ]);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSeeText('Signature developments');
    }

    public function test_featured_section_renders_a_two_column_reference_grid(): void
    {
        Project::factory()->published()->create([
            'name' => 'Benchmark Tower',
            'is_featured' => true,
            'project_status' => ProjectStatus::Ongoing,
            'land_area_value' => 12.5,
            'land_area_unit' => 'katha',
            'total_units' => 24,
            'expected_completion_at' => '2027-12-01',
        ]);

        $page = $this->makeGridPage([
            'source' => 'featured',
            'limit' => 6,
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        // The reference grid (2026-12-05): big landscape cards in a
        // two-column grid — no carousel viewport, no sliding track,
        // no arrows, no vertical category tag, no hover panel. The
        // facts live on the project page, not on the card. The card
        // measures are the template's own: image 4/3, name
        // clamp(28px, 2.4vw, 40px), status pill 9px bold.
        $response->assertSee('md:grid-cols-2', false);
        $response->assertSee('aspect-[4/3]', false);
        $response->assertDontSee('aspect-[3/2]', false);
        $response->assertDontSee('featured-viewport', false);
        $response->assertDontSee('featured-track', false);
        $response->assertDontSee('data-showcase-prev', false);
        $response->assertDontSee('data-showcase-next', false);
        $response->assertDontSee('aspect-[3/4]', false);
        $response->assertDontSee('[writing-mode:vertical-rl]', false);
        $response->assertDontSee('bg-surface-dark/90', false);
        $response->assertDontSeeText('12.50 Katha');
        $response->assertDontSeeText('24 units');
        $response->assertDontSeeText('Handover Dec 2027');
        $response->assertSeeText('Benchmark Tower');
        $response->assertSeeText('Ongoing');
    }

    public function test_featured_source_does_not_require_project_ids(): void
    {
        $validated = app(BlockRegistry::class)->get('project_grid')->validatedConfig([
            'source' => 'featured',
            'limit' => 6,
        ]);

        $this->assertSame('featured', $validated['source']);
    }

    public function test_manual_source_still_requires_project_ids(): void
    {
        $this->expectException(ValidationException::class);

        app(BlockRegistry::class)->get('project_grid')->validatedConfig([
            'source' => 'manual',
            'project_ids' => [],
        ]);
    }
}
