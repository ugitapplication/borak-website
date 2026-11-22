<?php

namespace Tests\Feature\Pages;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_fallback_shows_the_hero_search_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Find a project')
            ->assertSee('action="'.url('/projects').'"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="location"', false)
            ->assertSee('name="size"', false)
            ->assertSee('name="status"', false);
    }

    public function test_homepage_fallback_shows_only_published_featured_projects(): void
    {
        Project::factory()->published()->create(['name' => 'Featured Tower', 'is_featured' => true]);
        Project::factory()->published()->create(['name' => 'Ordinary Tower', 'is_featured' => false]);
        Project::factory()->create(['name' => 'Draft Featured Tower', 'is_featured' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Featured Tower')
            ->assertDontSee('Ordinary Tower')
            ->assertDontSee('Draft Featured Tower');
    }

    public function test_homepage_does_not_invent_trust_statistics(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('years of experience')
            ->assertDontSee('projects delivered');
    }
}
