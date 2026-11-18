<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Models\Page;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageRenderingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_published_page_is_publicly_accessible(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'Our Story',
            'slug' => 'our-story',
            'content' => '<p>Published body copy.</p>',
        ]);

        $this->get('/our-story')
            ->assertOk()
            ->assertSee('Our Story')
            ->assertSee('Published body copy.');
    }

    public function test_draft_page_returns_not_found(): void
    {
        Page::factory()->create([
            'slug' => 'private-draft',
            'content' => '<p>Secret draft.</p>',
        ]);

        $this->get('/private-draft')->assertNotFound();
    }

    public function test_unpublished_page_returns_not_found(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'temporarily-live']);

        $page->update(['status' => PageStatus::Draft]);

        $this->get('/temporarily-live')->assertNotFound();
    }

    public function test_authorized_user_can_preview_a_draft(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'slug' => 'draft-preview',
            'title' => 'Draft Preview',
            'content' => '<p>Draft body copy.</p>',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('Draft Preview')
            ->assertSee('Draft preview');

        $this->actingAs($editor)
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk()
            ->assertSee('Draft body copy.');
    }

    public function test_anonymous_user_cannot_preview_a_draft(): void
    {
        $page = Page::factory()->create(['slug' => 'draft-preview']);

        $this->get(route('admin.pages.preview', $page))
            ->assertRedirect();
    }

    public function test_user_without_page_permission_cannot_preview_a_draft(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create(['slug' => 'draft-preview']);

        $this->actingAs($user)
            ->get(route('admin.pages.preview', $page))
            ->assertForbidden();
    }

    public function test_reserved_paths_are_not_rendered_as_pages(): void
    {
        Page::factory()->published()->create([
            'slug' => 'contact',
            'title' => 'Reserved Contact',
        ]);

        // `/contact` is now the dedicated contact route; the reserved CMS
        // page must never be rendered there.
        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('Reserved Contact');

        $this->get('/login')->assertNotFound();
    }

    public function test_invalid_and_reserved_slugs_are_rejected_by_the_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Contact',
                'slug' => 'contact',
                'content' => '<p>Body.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Invalid Slug',
                'slug' => 'Invalid Slug',
                'content' => '<p>Body.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_seo_metadata_renders_with_escaped_values(): void
    {
        Page::factory()->published()->create([
            'title' => 'SEO Page',
            'slug' => 'seo-page',
            'excerpt' => 'Excerpt fallback.',
            'meta_title' => 'Custom SEO title',
            'meta_description' => 'Custom SEO description.',
            'canonical_url' => 'https://example.com/canonical',
        ]);

        $this->get('/seo-page')
            ->assertOk()
            ->assertSee('<title>Custom SEO title</title>', false)
            ->assertSee('name="description" content="Custom SEO description."', false)
            ->assertSee('rel="canonical" href="https://example.com/canonical"', false)
            ->assertSee('property="og:title" content="Custom SEO title"', false);
    }

    public function test_meta_values_are_escaped(): void
    {
        Page::factory()->published()->create([
            'title' => 'Escaped Page',
            'slug' => 'escaped-page',
            'meta_title' => '<script>alert(1)</script>',
        ]);

        $this->get('/escaped-page')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_stored_html_is_sanitized_before_rendering(): void
    {
        Page::factory()->published()->create([
            'slug' => 'safe-content',
            'content' => '<p>Hello <strong>world</strong>.</p><script>alert(1)</script><a href="javascript:alert(2)">bad link</a>',
        ]);

        $this->get('/safe-content')
            ->assertOk()
            ->assertSee('Hello <strong>world</strong>.', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert(2)', false);
    }

    public function test_slug_lookup_only_returns_published_pages(): void
    {
        Page::factory()->published()->create([
            'slug' => 'published-page',
            'content' => '<p>Public.</p>',
        ]);

        Page::factory()->create([
            'slug' => 'draft-page',
            'content' => '<p>Private.</p>',
        ]);

        $this->get('/published-page')->assertOk();
        $this->get('/draft-page')->assertNotFound();
        $this->get('/missing-page')->assertNotFound();
    }

    public function test_relative_media_urls_survive_sanitization(): void
    {
        Page::factory()->published()->create([
            'slug' => 'relative-media',
            'content' => '<p>Image</p><img src="/storage/media/variants/medium/hero.jpg" data-media-id="1" alt="Hero">',
        ]);

        $this->get('/relative-media')
            ->assertOk()
            ->assertSee('src="/storage/media/variants/medium/hero.jpg"', false)
            ->assertSee('alt="Hero"', false)
            ->assertDontSee('data-media-id', false);
    }

    public function test_absolute_media_urls_remain_valid(): void
    {
        Page::factory()->published()->create([
            'slug' => 'absolute-media',
            'content' => '<img src="https://cdn.example.test/media/hero.jpg" data-media-id="2" alt="CDN hero">',
        ]);

        $this->get('/absolute-media')
            ->assertOk()
            ->assertSee('src="https://cdn.example.test/media/hero.jpg"', false)
            ->assertDontSee('data-media-id', false);
    }

    public function test_unsafe_media_schemes_are_still_stripped(): void
    {
        Page::factory()->published()->create([
            'slug' => 'unsafe-media',
            'content' => '<img src="javascript:alert(1)" alt="x"><img src="data:image/svg+xml;base64,PHN2Zz4=" alt="y"><img src="/storage/media/ok.jpg" alt="z">',
        ]);

        $this->get('/unsafe-media')
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('data:image/svg+xml', false)
            ->assertSee('src="/storage/media/ok.jpg"', false);
    }

    public function test_relative_links_keep_working(): void
    {
        Page::factory()->published()->create([
            'slug' => 'relative-link',
            'content' => '<a href="/land-owners">Land owners</a>',
        ]);

        $this->get('/relative-link')
            ->assertOk()
            ->assertSee('href="/land-owners"', false);
    }
}
