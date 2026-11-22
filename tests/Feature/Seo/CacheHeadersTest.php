<?php

namespace Tests\Feature\Seo;

use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CacheHeadersTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_a_published_public_page_gets_a_short_shared_cache(): void
    {
        $response = $this->get('/projects')->assertOk();

        $this->assertStringContainsString(
            'max-age=300',
            (string) $response->headers->get('Cache-Control'),
        );
        $this->assertStringContainsString(
            'stale-while-revalidate=60',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_the_sitemap_index_is_cacheable(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString(
            'max-age=300',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_a_draft_preview_is_never_cached(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $page = Page::factory()->create([
            'slug' => 'draft-preview',
            'title' => 'Draft Preview',
            'content' => '<p>Draft body copy.</p>',
        ]);

        $response = $this->actingAs($editor)
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk();

        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control'),
        );
    }

    public function test_search_results_are_not_publicly_cached(): void
    {
        $response = $this->get('/search?q=borak')->assertOk();

        $this->assertStringNotContainsString(
            'max-age=300',
            (string) $response->headers->get('Cache-Control', ''),
        );
    }
}
