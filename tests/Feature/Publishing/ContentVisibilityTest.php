<?php

namespace Tests\Feature\Publishing;

use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-18 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_published_page_is_publicly_accessible(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'Published Page',
            'slug' => 'published-page',
            'content' => '<p>Body.</p>',
        ]);

        $this->get('/published-page')->assertOk()->assertSee('Published Page');
    }

    public function test_draft_page_returns_not_found(): void
    {
        $page = Page::factory()->create(['slug' => 'draft-page']);

        $this->get('/draft-page')->assertNotFound();
    }

    public function test_future_scheduled_page_returns_not_found(): void
    {
        $page = Page::factory()->scheduled(CarbonImmutable::parse('2026-11-20 04:30:00'))
            ->create(['slug' => 'scheduled-page']);

        $this->get('/scheduled-page')->assertNotFound();
    }

    public function test_draft_project_returns_not_found(): void
    {
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->for($category, 'category')
            ->create(['slug' => 'draft-project']);

        $this->get('/projects/draft-project')->assertNotFound();
    }

    public function test_future_scheduled_project_returns_not_found(): void
    {
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->scheduled(CarbonImmutable::parse('2026-11-20 04:30:00'))
            ->for($category, 'category')
            ->create(['slug' => 'scheduled-project']);

        $this->get('/projects/scheduled-project')->assertNotFound();
    }

    public function test_published_project_is_publicly_accessible(): void
    {
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->published()->for($category, 'category')
            ->create(['slug' => 'published-project', 'name' => 'Published Project']);

        $this->get('/projects/published-project')->assertOk()->assertSee('Published Project');
    }

    public function test_published_scope_excludes_future_and_draft_pages(): void
    {
        Page::factory()->published()->create(['slug' => 'pub']);
        Page::factory()->create(['slug' => 'draft']);
        Page::factory()->scheduled(CarbonImmutable::parse('2026-11-20 04:30:00'))
            ->create(['slug' => 'scheduled']);

        $this->assertSame(['pub'], Page::query()->published()->pluck('slug')->all());
    }

    public function test_published_scope_excludes_future_and_draft_projects(): void
    {
        $category = ProjectCategory::factory()->create();

        Project::factory()->published()->for($category, 'category')->create(['slug' => 'pub']);
        Project::factory()->for($category, 'category')->create(['slug' => 'draft']);
        Project::factory()->scheduled(CarbonImmutable::parse('2026-11-20 04:30:00'))
            ->for($category, 'category')
            ->create(['slug' => 'scheduled']);

        $this->assertSame(['pub'], Project::query()->published()->ordered()->pluck('slug')->all());
    }

    public function test_soft_deleted_published_page_is_inaccessible(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'deleted-page']);
        $page->delete();

        $this->get('/deleted-page')->assertNotFound();
    }

    public function test_soft_deleted_published_project_is_inaccessible(): void
    {
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->published()->for($category, 'category')
            ->create(['slug' => 'deleted-project']);
        $project->delete();

        $this->get('/projects/deleted-project')->assertNotFound();
    }
}
