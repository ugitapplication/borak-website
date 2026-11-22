<?php

namespace Tests\Feature\Projects;

use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sitemap_index_points_at_the_three_segments(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $content = (string) $response->getContent();

        $this->assertStringContainsString('<sitemapindex', $content);
        $this->assertStringContainsString('<loc>'.route('sitemap.pages').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('sitemap.projects').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('sitemap.documents').'</loc>', $content);
        // No news segment: there is no Article model until Phase 5, and an
        // empty segment must not be emitted.
        $this->assertStringNotContainsString('sitemap-news', $content);
    }

    public function test_the_pages_segment_lists_published_pages_and_hubs(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us']);

        $content = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('projects.index').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.url('/about-us').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('investors.index').'</loc>', $content);
        $this->assertStringContainsString('<loc>'.route('governance.index').'</loc>', $content);
    }

    public function test_the_projects_segment_lists_published_projects(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'published-project']);

        $content = (string) $this->get('/sitemap-projects.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('<loc>'.$project->publicUrl().'</loc>', $content);
    }

    public function test_the_documents_segment_lists_public_documents_only(): void
    {
        $public = InvestorDocument::factory()->published()->create(['title' => 'Public Statement']);
        InvestorDocument::factory()->published()->gated()->create(['title' => 'Gated Statement']);
        InvestorDocument::factory()->create(['title' => 'Draft Statement']);

        $content = (string) $this->get('/sitemap-documents.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.$public->downloadUrl().'</loc>', $content);
        $this->assertStringNotContainsString('Gated Statement', $content);
        $this->assertStringNotContainsString('Draft Statement', $content);
    }

    public function test_the_segments_exclude_drafts_deleted_and_scheduled_records(): void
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

        $pages = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $projects = (string) $this->get('/sitemap-projects.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('draft-page', $pages);
        $this->assertStringNotContainsString('deleted-page', $pages);
        $this->assertStringNotContainsString('draft-project', $projects);
        $this->assertStringNotContainsString('deleted-project', $projects);
        $this->assertStringNotContainsString('scheduled-project', $projects);
    }

    public function test_the_projects_segment_contains_each_project_url_once(): void
    {
        Project::factory()->published()->create([
            'name' => 'Duplicate Check Project',
            'slug' => 'duplicate-check-project',
        ]);

        $content = (string) $this->get('/sitemap-projects.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, '<loc>'.url('/projects/duplicate-check-project').'</loc>'));
    }

    public function test_the_pages_segment_does_not_duplicate_the_homepage_entry(): void
    {
        Page::factory()->published()->create(['slug' => 'home']);

        $content = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, '<loc>'.url('/').'</loc>'));
    }

    public function test_the_human_sitemap_lists_public_pages_without_drafts(): void
    {
        Page::factory()->published()->create(['slug' => 'about-us', 'title' => 'About Us']);
        Page::factory()->create(['slug' => 'draft-page', 'title' => 'Draft Page']);

        $response = $this->get('/sitemap')->assertOk();

        $response->assertSee('About Us')->assertDontSee('Draft Page');
    }
}
