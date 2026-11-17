<?php

namespace Tests\Feature\Projects;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sitemap_is_served_as_xml(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<urlset', (string) $response->getContent());
    }

    public function test_the_sitemap_lists_published_projects_and_pages(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);

        $project = Project::factory()->published()->create(['slug' => 'published-project']);

        $response = $this->get('/sitemap.xml')->assertOk();

        $response
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.route('projects.index').'</loc>', false)
            ->assertSee('<loc>'.url('/about-us').'</loc>', false)
            ->assertSee('<loc>'.$project->publicUrl().'</loc>', false);
    }

    public function test_the_sitemap_excludes_drafts_deleted_and_scheduled_records(): void
    {
        Page::factory()->create(['slug' => 'draft-page']);
        Project::factory()->create(['slug' => 'draft-project']);

        $deletedPage = Page::factory()->published()->create(['slug' => 'deleted-page']);
        $deletedPage->delete();

        $deletedProject = Project::factory()->published()->create(['slug' => 'deleted-project']);
        $deletedProject->delete();

        Project::factory()->published()->create([
            'slug' => 'scheduled-project',
            'published_at' => now()->addDay(),
        ]);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('draft-page', $content);
        $this->assertStringNotContainsString('draft-project', $content);
        $this->assertStringNotContainsString('deleted-page', $content);
        $this->assertStringNotContainsString('deleted-project', $content);
        $this->assertStringNotContainsString('scheduled-project', $content);
    }

    public function test_the_sitemap_contains_each_project_url_once(): void
    {
        Project::factory()->published()->create([
            'name' => 'Duplicate Check Project',
            'slug' => 'duplicate-check-project',
        ]);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, '<loc>'.url('/projects/duplicate-check-project').'</loc>'));
    }

    public function test_the_sitemap_does_not_duplicate_the_homepage_entry(): void
    {
        Page::factory()->published()->create(['slug' => 'home']);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, '<loc>'.url('/').'</loc>'));
    }
}
