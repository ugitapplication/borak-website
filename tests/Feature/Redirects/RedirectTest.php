<?php

namespace Tests\Feature\Redirects;

use App\Enums\RedirectStatusCode;
use App\Models\Page;
use App\Models\Redirect;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class RedirectTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_permanent_redirect_serves_301_and_preserves_query_parameters(): void
    {
        Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
            'status_code' => RedirectStatusCode::PermanentlyMoved,
        ]);

        $this->get('/about-us')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company'));

        $this->get('/about-us?utm_source=newsletter')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company').'?utm_source=newsletter');
    }

    public function test_temporary_redirect_serves_302(): void
    {
        Redirect::query()->create([
            'source_path' => '/company-profile',
            'target_url' => '/company',
            'status_code' => RedirectStatusCode::TemporarilyMoved,
        ]);

        $this->get('/company-profile')
            ->assertStatus(302)
            ->assertHeader('Location', url('/company'));
    }

    public function test_retired_content_returns_410(): void
    {
        Redirect::query()->create([
            'source_path' => '/old-campaign',
            'target_url' => null,
            'status_code' => RedirectStatusCode::Gone,
        ]);

        $this->get('/old-campaign')->assertStatus(410);
    }

    public function test_redirect_keeps_its_configured_query_string(): void
    {
        Redirect::query()->create([
            'source_path' => '/promo',
            'target_url' => '/company?ref=legacy',
        ]);

        $this->get('/promo?utm_source=x')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company').'?ref=legacy');
    }

    public function test_inactive_redirect_falls_through_to_normal_routing(): void
    {
        Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
            'is_active' => false,
        ]);

        $this->get('/about-us')->assertNotFound();
    }

    public function test_redirect_source_is_matched_canonical_case_insensitively(): void
    {
        Redirect::query()->create([
            'source_path' => '/About-Us',
            'target_url' => '/company',
        ]);

        $this->get('/ABOUT-US/')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company'));
    }

    public function test_module_routes_are_not_shadowed_by_a_redirect(): void
    {
        // A redirect whose source collides with a real module route must
        // never win: the explicit application route takes precedence.
        Redirect::query()->create([
            'source_path' => '/projects',
            'target_url' => '/company',
        ]);

        $this->get('/projects')->assertOk();
    }

    public function test_cms_pages_do_not_win_over_a_redirect_for_the_same_path(): void
    {
        Page::factory()->published()->create([
            'slug' => 'about-us',
            'title' => 'Legacy About',
        ]);

        Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
        ]);

        $this->get('/about-us')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company'));
    }

    public function test_duplicate_source_paths_are_rejected(): void
    {
        Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
        ]);

        $this->assertInstanceOf(Redirect::class, Redirect::query()->first());

        $this->expectException(ValidationException::class);

        Redirect::query()->create([
            'source_path' => '/About-Us',
            'target_url' => '/company',
        ]);
    }

    public function test_self_referential_redirect_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/about-us',
        ]);
    }

    public function test_redirect_loop_is_rejected_at_write_time(): void
    {
        Redirect::query()->create([
            'source_path' => '/a',
            'target_url' => '/b',
        ]);

        Redirect::query()->create([
            'source_path' => '/b',
            'target_url' => '/c',
        ]);

        $this->expectException(ValidationException::class);

        Redirect::query()->create([
            'source_path' => '/c',
            'target_url' => '/a',
        ]);
    }

    public function test_unsafe_target_schemes_are_rejected(): void
    {
        foreach (['javascript:alert(1)', '//evil.example.com/x', 'ftp://files.example.com/x'] as $target) {
            $this->expectException(ValidationException::class);

            Redirect::query()->create([
                'source_path' => '/unsafe',
                'target_url' => $target,
            ]);
        }
    }

    public function test_external_http_target_is_allowed(): void
    {
        Redirect::query()->create([
            'source_path' => '/docs',
            'target_url' => 'https://example.com/docs',
        ]);

        $this->get('/docs')
            ->assertStatus(301)
            ->assertHeader('Location', 'https://example.com/docs');
    }

    public function test_the_root_path_cannot_be_redirected(): void
    {
        $this->expectException(ValidationException::class);

        Redirect::query()->create([
            'source_path' => '/',
            'target_url' => '/company',
        ]);
    }

    public function test_hits_are_recorded_without_touching_updated_at(): void
    {
        $redirect = Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
        ]);

        $updatedAt = $redirect->updated_at;

        $this->get('/about-us');
        $this->get('/about-us');

        $this->assertDatabaseHas('redirects', [
            'id' => $redirect->getKey(),
            'hit_count' => 2,
        ]);

        $this->assertSame(
            $updatedAt->format('Y-m-d H:i:s'),
            $redirect->fresh()->updated_at->format('Y-m-d H:i:s'),
        );
    }

    public function test_redirect_resource_is_managed_by_authorized_roles(): void
    {
        $redirect = Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
        ]);

        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager)
            ->get('/admin/redirects')
            ->assertOk();

        $this->actingAs($manager)
            ->get('/admin/redirects/'.$redirect->getKey().'/edit')
            ->assertOk();
    }

    public function test_unauthorized_users_cannot_manage_redirects(): void
    {
        $redirect = Redirect::query()->create([
            'source_path' => '/about-us',
            'target_url' => '/company',
        ]);

        $viewer = $this->userWithRole(Roles::VIEWER);

        // Viewers are not permitted to create or edit redirect rules.
        $this->actingAs($viewer)
            ->get('/admin/redirects/create')
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get('/admin/redirects/'.$redirect->getKey().'/edit')
            ->assertForbidden();
    }
}
