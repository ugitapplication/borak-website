<?php

namespace Tests\Feature\Projects;

use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageFeaturedProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Page::factory()->published()->create([
            'slug' => 'home',
            'title' => 'BORAK Home',
            'content' => '<p>Welcome.</p>',
        ]);
    }

    public function test_featured_published_projects_are_shown_with_a_link_to_all_projects(): void
    {
        $featured = Project::factory()->published()->create([
            'name' => 'Featured Residence',
            'is_featured' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Featured projects')
            ->assertSee('Featured Residence')
            ->assertSee('href="'.route('projects.index').'"', false)
            ->assertSee($featured->publicUrl());
    }

    public function test_non_featured_projects_are_not_shown(): void
    {
        Project::factory()->published()->create(['name' => 'Ordinary Residence', 'is_featured' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Ordinary Residence')
            ->assertDontSee('Featured projects');
    }

    public function test_draft_and_deleted_featured_projects_are_not_shown(): void
    {
        Project::factory()->create(['name' => 'Draft Featured', 'is_featured' => true]);

        $deleted = Project::factory()->published()->create(['name' => 'Deleted Featured', 'is_featured' => true]);
        $deleted->delete();

        $scheduled = Project::factory()->published()->create([
            'name' => 'Scheduled Featured',
            'is_featured' => true,
            'published_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Draft Featured')
            ->assertDontSee('Deleted Featured')
            ->assertDontSee('Scheduled Featured');
    }

    public function test_featured_projects_respect_display_order_and_are_limited_to_three(): void
    {
        foreach ([40, 10, 30, 20] as $index => $order) {
            Project::factory()->published()->create([
                'name' => 'Featured Project '.$order,
                'is_featured' => true,
                'display_order' => $order,
            ]);
        }

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Featured Project 10', $html);
        $this->assertStringContainsString('Featured Project 20', $html);
        $this->assertStringContainsString('Featured Project 30', $html);
        $this->assertStringNotContainsString('Featured Project 40', $html);

        $this->assertLessThan(
            strpos($html, 'Featured Project 20'),
            strpos($html, 'Featured Project 10'),
        );
        $this->assertLessThan(
            strpos($html, 'Featured Project 30'),
            strpos($html, 'Featured Project 20'),
        );
    }

    public function test_the_fallback_homepage_also_shows_featured_projects(): void
    {
        Page::query()->where('slug', 'home')->delete();

        Project::factory()->published()->create([
            'name' => 'Fallback Residence',
            'is_featured' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Fallback Residence')
            ->assertSee('Featured projects');
    }

    public function test_featured_cards_never_expose_private_cover_media(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Private Cover Residence',
            'is_featured' => true,
        ]);

        $privateCover = Media::factory()->create();

        MediaReference::query()->create([
            'media_id' => $privateCover->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Private Cover Residence', $html);
        $this->assertStringNotContainsString('/media/'.$privateCover->getKey().'/file', $html);
    }

    public function test_the_homepage_provides_category_context_for_featured_projects(): void
    {
        $category = ProjectCategory::factory()->create(['name' => 'Waterfront Living']);

        Project::factory()->published()->create([
            'name' => 'Waterfront Residence',
            'is_featured' => true,
            'category_id' => $category->getKey(),
        ]);

        $this->get('/')->assertOk()->assertSee('Waterfront Living');
    }
}
