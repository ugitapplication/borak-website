<?php

namespace Tests\Feature\Pages;

use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * The public shell is shared by every rendered page: header, navigation,
 * footer, skip link and the built frontend assets.
 */
class PublicLayoutTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_published_page_renders_inside_the_shared_site_shell(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'About Us',
            'slug' => 'about-us',
            'content' => '<p>Body copy.</p>',
        ]);

        NavigationItem::factory()->forPage($page)->create([
            'label' => 'About Us',
            'sort_order' => 10,
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('class="skip-link"', false)
            ->assertSee('<header', false)
            ->assertSee('aria-label="Primary"', false)
            ->assertSee('id="site-menu-overlay"', false)
            ->assertSee('<footer', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('images/borak-logo.svg', false)
            ->assertSee('images/borak-logo-light.svg', false)
            ->assertSee('id="bre-loader"', false)
            ->assertSee('site-header__bar', false)
            ->assertDontSee('aria-label="Quick actions"', false);
    }

    public function test_settings_logos_override_the_built_in_svg_logos(): void
    {
        $dark = Media::factory()->public()->create();
        $light = Media::factory()->public()->create();

        SiteSetting::factory()->create([
            'logo_media_id' => $dark->getKey(),
            'logo_light_media_id' => $light->getKey(),
        ]);

        Page::factory()->published()->create([
            'slug' => 'about-us',
            'content' => '<p>Body copy.</p>',
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee($dark->uuid, false)
            ->assertSee($light->uuid, false)
            ->assertDontSee('images/borak-logo.svg', false)
            ->assertDontSee('images/borak-logo-light.svg', false);
    }

    public function test_current_page_is_marked_in_the_navigation(): void
    {
        $about = Page::factory()->published()->create([
            'slug' => 'about-us',
            'content' => '<p>Body copy.</p>',
        ]);
        $landOwners = Page::factory()->published()->create([
            'slug' => 'land-owners',
            'content' => '<p>Land owner copy.</p>',
        ]);

        NavigationItem::factory()->forPage($about)->create(['label' => 'About Us', 'sort_order' => 10]);
        NavigationItem::factory()->forPage($landOwners)->create(['label' => 'Land Owners', 'sort_order' => 20]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSeeInOrder(['About Us', 'Land Owners']);
    }

    public function test_preview_renders_the_shell_and_stays_noindex(): void
    {
        $published = Page::factory()->published()->create([
            'slug' => 'about-us',
            'content' => '<p>Published body.</p>',
        ]);

        NavigationItem::factory()->forPage($published)->create([
            'label' => 'About Us',
            'sort_order' => 10,
        ]);

        $page = Page::factory()->create([
            'title' => 'Draft Preview',
            'slug' => 'draft-preview',
            'content' => '<p>Draft body.</p>',
        ]);

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Draft preview')
            ->assertDontSee('id="bre-loader"', false);

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk()
            ->assertSee('aria-label="Primary"', false)
            ->assertSee('<footer', false)
            ->assertDontSee('id="bre-loader"', false);
    }

    public function test_draft_pages_still_return_not_found(): void
    {
        Page::factory()->create([
            'slug' => 'not-public',
            'content' => '<p>Secret.</p>',
        ]);

        $this->get('/not-public')->assertNotFound();
    }
}
