<?php

namespace Tests\Feature\Company;

use App\Enums\RedirectStatusCode;
use App\Models\Person;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A retired leadership slug redirects instead of 404ing. The global
 * redirect middleware defers to the leadership detail route (it matches
 * every slug), so the Redirect row a slug change saves is honoured here
 * in CompanyLeadershipController::show() — only after the published
 * person lookup, so a stale row can never hijack a live address.
 */
class PersonSlugRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_leadership_slug_redirects_to_the_new_address(): void
    {
        $person = Person::factory()->published()->create([
            'name' => 'Redirected Person',
            'slug' => 'redirected-person',
        ]);

        Redirect::query()->create([
            'source_path' => '/company/leadership/old-slug',
            'target_url' => '/company/leadership/redirected-person',
            'status_code' => RedirectStatusCode::PermanentlyMoved,
        ]);

        $this->get('/company/leadership/old-slug')
            ->assertStatus(301)
            ->assertHeader('Location', url('/company/leadership/redirected-person'));

        $this->assertSame(1, Redirect::query()->where('source_path', '/company/leadership/old-slug')->value('hit_count'));
        $this->assertSame($person->getKey(), Person::query()->where('slug', 'redirected-person')->value('id'));
    }

    public function test_retired_leadership_slug_with_a_gone_rule_returns_410(): void
    {
        Redirect::query()->create([
            'source_path' => '/company/leadership/retired-person',
            'target_url' => null,
            'status_code' => RedirectStatusCode::Gone,
        ]);

        $this->get('/company/leadership/retired-person')->assertStatus(410);
    }

    public function test_live_address_is_never_hijacked_by_a_stale_redirect(): void
    {
        Person::factory()->published()->create([
            'name' => 'Live Person',
            'slug' => 'live-person',
        ]);

        Redirect::query()->create([
            'source_path' => '/company/leadership/live-person',
            'target_url' => '/company/leadership/somewhere-else',
            'status_code' => RedirectStatusCode::PermanentlyMoved,
        ]);

        $this->get('/company/leadership/live-person')->assertOk();
    }

    public function test_unknown_slug_without_a_redirect_still_404s(): void
    {
        $this->get('/company/leadership/no-such-person')->assertNotFound();
    }
}
