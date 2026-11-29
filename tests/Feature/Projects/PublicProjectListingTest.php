<?php

namespace Tests\Feature\Projects;

use App\Enums\ProgressCalculationMode;
use App\Enums\ProjectStatus;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_projects_are_listed(): void
    {
        Project::factory()->published()->create(['name' => 'Published Tower']);
        Project::factory()->create(['name' => 'Draft Tower']);

        $deleted = Project::factory()->published()->create(['name' => 'Deleted Tower']);
        $deleted->delete();

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Published Tower')
            ->assertDontSee('Draft Tower')
            ->assertDontSee('Deleted Tower');
    }

    public function test_the_listing_emits_an_item_list_of_the_rendered_projects(): void
    {
        Project::factory()->published()->create(['name' => 'Listed Tower']);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('ItemList')
            ->assertSee('Listed Tower');
    }

    public function test_an_ongoing_project_shows_its_construction_progress_on_the_card(): void
    {
        Project::factory()->published()->create([
            'name' => 'Rising Tower',
            'project_status' => ProjectStatus::Ongoing,
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 45,
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('45%');
    }

    public function test_the_hero_shows_breadcrumbs_and_the_portfolio_count(): void
    {
        Project::factory()->published()->create(['name' => 'Counted Tower']);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('1 project');
    }

    public function test_the_fragment_response_returns_only_the_results_for_instant_filtering(): void
    {
        Project::factory()->published()->create(['name' => 'Fragment Tower']);

        $response = $this->get('/projects', ['X-Projects-Fragment' => '1']);

        $response->assertOk()
            ->assertSee('Fragment Tower')
            ->assertDontSee('Talk to sales')
            ->assertHeader('X-Result-Count', '1');
    }

    public function test_active_filters_render_as_removable_chips(): void
    {
        Project::factory()->published()->create([
            'name' => 'Chip Tower',
            'project_status' => ProjectStatus::Ongoing,
        ]);

        $this->get('/projects?status=ongoing')
            ->assertOk()
            ->assertSee('data-filter-chips', false)
            ->assertSee('Remove filter Ongoing');
    }

    public function test_projects_are_ordered_by_display_order(): void
    {
        Project::factory()->published()->create(['name' => 'Second Project', 'display_order' => 20]);
        Project::factory()->published()->create(['name' => 'First Project', 'display_order' => 10]);

        $this->get('/projects')
            ->assertOk()
            ->assertSeeInOrder(['First Project', 'Second Project']);
    }

    public function test_published_projects_are_paginated(): void
    {
        Project::factory()->published()->count(12)->create();
        Project::factory()->published()->create(['name' => 'Thirteenth Project', 'display_order' => 999]);

        $this->get('/projects')
            ->assertOk()
            ->assertDontSee('Thirteenth Project');

        $this->get('/projects?page=2')
            ->assertOk()
            ->assertSee('Thirteenth Project');
    }

    public function test_instant_filtering_intercepts_only_pagination_and_chip_links(): void
    {
        Project::factory()->published()->count(13)->create();

        $this->get('/projects')
            ->assertOk()
            ->assertSee('data-pagination', false)
            ->assertSee('#project-results [data-pagination] a', false)
            ->assertDontSee('#project-results a, [data-filter-chips] a', false);
    }

    public function test_empty_state_is_shown_when_nothing_is_published(): void
    {
        Project::factory()->create();

        $this->get('/projects')
            ->assertOk()
            ->assertSee('No projects to show yet');
    }

    public function test_category_filter_shows_only_that_category(): void
    {
        $residential = ProjectCategory::factory()->create(['name' => 'Residential', 'slug' => 'residential']);
        $commercial = ProjectCategory::factory()->create(['name' => 'Commercial', 'slug' => 'commercial']);

        Project::factory()->published()->create(['name' => 'Residential One', 'category_id' => $residential->getKey()]);
        Project::factory()->published()->create(['name' => 'Commercial One', 'category_id' => $commercial->getKey()]);

        $this->get('/projects?category=residential')
            ->assertOk()
            ->assertSee('Residential One')
            ->assertDontSee('Commercial One');
    }

    public function test_category_filter_never_leaks_drafts_or_deleted_projects(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        Project::factory()->published()->create(['name' => 'Live Project', 'category_id' => $category->getKey()]);
        Project::factory()->create(['name' => 'Draft Project', 'category_id' => $category->getKey()]);

        $deleted = Project::factory()->published()->create(['name' => 'Deleted Project', 'category_id' => $category->getKey()]);
        $deleted->delete();

        $this->get('/projects?category=residential')
            ->assertOk()
            ->assertSee('Live Project')
            ->assertDontSee('Draft Project')
            ->assertDontSee('Deleted Project');
    }

    public function test_only_categories_with_published_projects_are_offered(): void
    {
        $withPublished = ProjectCategory::factory()->create(['name' => 'Residential', 'slug' => 'residential']);
        $draftOnly = ProjectCategory::factory()->create(['name' => 'Commercial', 'slug' => 'commercial']);
        ProjectCategory::factory()->create(['name' => 'Industrial', 'slug' => 'industrial']);

        Project::factory()->published()->create(['category_id' => $withPublished->getKey()]);
        Project::factory()->create(['category_id' => $draftOnly->getKey()]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Residential')
            ->assertDontSee('Commercial')
            ->assertDontSee('Industrial');
    }

    public function test_inactive_category_with_published_projects_remains_browsable(): void
    {
        $category = ProjectCategory::factory()->create([
            'name' => 'Legacy',
            'slug' => 'legacy',
            'is_active' => false,
        ]);

        Project::factory()->published()->create(['name' => 'Legacy Tower', 'category_id' => $category->getKey()]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Legacy');

        $this->get('/projects?category=legacy')
            ->assertOk()
            ->assertSee('Legacy Tower');
    }

    public function test_unknown_or_hidden_category_slug_returns_not_found(): void
    {
        $draftOnly = ProjectCategory::factory()->create(['slug' => 'commercial']);
        Project::factory()->create(['category_id' => $draftOnly->getKey()]);

        $this->get('/projects?category=commercial')->assertNotFound();
        $this->get('/projects?category=does-not-exist')->assertNotFound();
    }

    public function test_private_cover_media_is_never_rendered_on_the_listing(): void
    {
        $project = Project::factory()->published()->create(['name' => 'Private Cover Project']);
        $private = Media::factory()->create(['visibility' => Media::VISIBILITY_PRIVATE]);

        MediaReference::query()->create([
            'media_id' => $private->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Private Cover Project')
            ->assertDontSee('/media/'.$private->getKey().'/file', false);
    }
}
