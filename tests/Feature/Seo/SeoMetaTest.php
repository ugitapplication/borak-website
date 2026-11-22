<?php

namespace Tests\Feature\Seo;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class SeoMetaTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_the_homepage_has_meta_canonical_twitter_and_organization_schema(): void
    {
        Page::factory()->published()->create([
            'title' => 'Welcome to BORAK',
            'slug' => 'home',
            'excerpt' => 'A short homepage summary.',
            'meta_description' => 'Homepage meta description for search.',
            'content' => '<p>Homepage body copy.</p>',
        ]);

        $response = $this->get('/')->assertOk();

        $response
            ->assertSee('<meta name="description" content="Homepage meta description for search.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'"', false)
            ->assertSee('<meta name="twitter:card" content="summary"', false)
            ->assertSee('<meta name="twitter:title"', false)
            ->assertSee('\u0022@type\u0022:\u0022Organization\u0022', false)
            ->assertSee('instrument-sans-400-normal.woff2', false)
            ->assertSee('instrument-sans-600-normal.woff2', false)
            ->assertSee('instrument-serif-400-normal.woff2', false);
    }

    public function test_the_homepage_has_a_sticky_mobile_cta_without_whatsapp(): void
    {
        $response = $this->get('/')->assertOk();

        $response
            ->assertSee('aria-label="Quick actions"', false)
            ->assertSee('Enquire', false)
            ->assertDontSee('WhatsApp');
    }

    public function test_a_project_detail_has_residence_and_breadcrumb_schema(): void
    {
        $project = Project::factory()->published()->create([
            'name' => 'Borak Park Valley',
            'slug' => 'borak-park-valley',
        ]);

        $response = $this->get('/projects/borak-park-valley')->assertOk();

        $response
            ->assertSee('<link rel="canonical" href="'.$project->canonicalUrl().'"', false)
            ->assertSee('<meta name="twitter:card" content="summary"', false)
            ->assertSee('\u0022@type\u0022:\u0022Residence\u0022', false)
            ->assertSee('\u0022@type\u0022:\u0022BreadcrumbList\u0022', false)
            ->assertSee('Borak Park Valley', false);
    }

    public function test_the_investors_hub_has_collection_page_schema(): void
    {
        $response = $this->get('/investors')->assertOk();

        $response
            ->assertSee('<link rel="canonical" href="'.route('investors.index').'"', false)
            ->assertSee('\u0022@type\u0022:\u0022CollectionPage\u0022', false)
            ->assertSee('\u0022@type\u0022:\u0022BreadcrumbList\u0022', false);
    }

    public function test_a_cms_page_uses_its_hero_image_as_the_og_image(): void
    {
        $image = Media::factory()->public()->create([
            'alt_text' => 'Borak hero photograph',
        ]);

        $page = Page::factory()->published()->create([
            'slug' => 'hero-page',
            'title' => 'Hero Page',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'hero',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'heading' => 'Welcome to Borak',
                'align' => 'left',
                'background_media_id' => $image->id,
            ],
            'is_enabled' => true,
        ]);

        $response = $this->get('/hero-page')->assertOk();

        $response
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image"', false)
            ->assertSee('<meta property="og:image:alt" content="Borak hero photograph"', false);
    }

    public function test_a_draft_preview_is_noindex(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $page = Page::factory()->create([
            'slug' => 'draft-preview',
            'title' => 'Draft Preview',
            'content' => '<p>Draft body copy.</p>',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_a_draft_page_is_never_publicly_reachable(): void
    {
        Page::factory()->create(['slug' => 'never-public', 'title' => 'Never Public']);

        $this->get('/never-public')->assertNotFound();
    }
}
