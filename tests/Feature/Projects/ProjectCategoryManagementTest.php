<?php

namespace Tests\Feature\Projects;

use App\Filament\Resources\ProjectCategories\Pages\CreateProjectCategory;
use App\Filament\Resources\ProjectCategories\Pages\ListProjectCategories;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectCategoryManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_create_a_category(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateProjectCategory::class)
            ->fillForm([
                'name' => 'Residential High-Rise',
                'slug' => 'residential-high-rise',
                'description' => 'Tower developments.',
                'sort_order' => 7,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('project_categories', [
            'slug' => 'residential-high-rise',
            'name' => 'Residential High-Rise',
            'sort_order' => 7,
            'is_active' => true,
        ]);
    }

    public function test_slug_is_generated_from_the_name_when_empty(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateProjectCategory::class)
            ->set('data.name', 'Commercial Mall')
            ->assertSet('data.slug', 'commercial-mall');
    }

    public function test_user_without_permission_cannot_open_category_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/project-categories')->assertForbidden();
        $this->get('/admin/project-categories/create')->assertForbidden();
    }

    public function test_editor_can_view_the_list_but_cannot_create_a_category(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        $this->get('/admin/project-categories')->assertOk();
        $this->get('/admin/project-categories/create')->assertForbidden();
    }

    public function test_viewer_can_view_the_list_but_cannot_change_categories(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/project-categories')->assertOk();
        $this->get('/admin/project-categories/create')->assertForbidden();
    }

    public function test_deleting_an_unused_category_succeeds(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('delete', $category);

        $this->assertSoftDeleted('project_categories', ['id' => $category->getKey()]);
    }

    public function test_deleting_a_category_referenced_by_a_project_is_blocked(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create();
        Project::factory()->create(['category_id' => $category->getKey()]);

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('delete', $category)
            ->assertNotified('This category is in use');

        $this->assertDatabaseHas('project_categories', ['id' => $category->getKey(), 'deleted_at' => null]);
    }

    public function test_deleting_a_category_referenced_by_a_soft_deleted_project_is_blocked(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->create(['category_id' => $category->getKey()]);
        $project->delete();

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('delete', $category)
            ->assertNotified('This category is in use');

        $this->assertDatabaseHas('project_categories', ['id' => $category->getKey(), 'deleted_at' => null]);
    }

    public function test_restoring_a_soft_deleted_category_brings_it_back(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create();
        $category->delete();

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('restore', ProjectCategory::withTrashed()->findOrFail($category->getKey()));

        $this->assertNotSoftDeleted('project_categories', ['id' => $category->getKey()]);
    }

    public function test_deactivating_a_category_keeps_published_projects_visible(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->published()->create(['category_id' => $category->getKey()]);

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('toggleActive', $category)
            ->assertHasNoTableActionErrors();

        $this->assertFalse($category->fresh()->is_active);
        $this->assertTrue(Project::published()->whereKey($project->getKey())->exists());
    }

    public function test_deactivated_category_can_be_reactivated(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $category = ProjectCategory::factory()->create(['is_active' => false]);

        $this->actingAs($admin);

        Livewire::test(ListProjectCategories::class)
            ->callTableAction('toggleActive', $category)
            ->assertHasNoTableActionErrors();

        $this->assertTrue($category->fresh()->is_active);
    }
}
