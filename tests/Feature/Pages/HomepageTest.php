<?php

namespace Tests\Feature\Pages;

use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_published_home_page_is_served_at_the_site_root(): void
    {
        Page::factory()->published()->create([
            'title' => 'Welcome to BORAK',
            'slug' => 'home',
            'excerpt' => 'A short homepage summary.',
            'content' => '<p>Homepage body copy.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Welcome to BORAK</title>', false)
            ->assertSee('Homepage body copy.')
            ->assertSee('A short homepage summary.')
            ->assertSee('page--home', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    }

    public function test_homepage_content_still_passes_through_the_sanitizer(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Safe content.</p><script>alert(1)</script><p><a href="javascript:alert(1)">Bad link</a></p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Safe content.')
            ->assertDontSee('<script>', false)
            ->assertDontSee('javascript:', false);
    }

    public function test_custom_canonical_url_is_preserved_for_the_homepage(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Homepage.</p>',
            'canonical_url' => 'https://example.com/home-canonical',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://example.com/home-canonical">', false);
    }

    public function test_home_slug_is_not_publicly_served_at_slash_home(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Homepage.</p>',
        ]);

        $this->get('/home')->assertNotFound();
    }

    public function test_a_controlled_fallback_is_shown_when_no_home_page_is_published(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('site.name'))
            ->assertSee('Homepage content will appear here once it is published.')
            ->assertDontSee('Laravel')
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    }

    public function test_a_draft_home_page_is_not_served_publicly(): void
    {
        Page::factory()->create([
            'slug' => 'home',
            'content' => '<p>Secret homepage.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Secret homepage.')
            ->assertSee('Homepage content will appear here once it is published.');
    }

    public function test_authorized_user_can_preview_a_draft_home_page(): void
    {
        $page = Page::factory()->create([
            'title' => 'Draft Home',
            'slug' => 'home',
            'content' => '<p>Draft homepage body.</p>',
        ]);

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Draft preview');

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk()
            ->assertSee('Draft homepage body.')
            ->assertSee('page--home', false);
    }
}
