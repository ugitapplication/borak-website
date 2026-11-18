<?php

namespace Tests\Feature\Projects;

use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_new_project_permissions_are_seeded_and_grouped(): void
    {
        $expected = [
            Permissions::PROJECTS_VIEW,
            Permissions::PROJECTS_CREATE,
            Permissions::PROJECTS_UPDATE,
            Permissions::PROJECTS_DELETE,
            Permissions::PROJECTS_PUBLISH,
            Permissions::PROJECT_CATEGORIES_VIEW,
            Permissions::PROJECT_CATEGORIES_CREATE,
            Permissions::PROJECT_CATEGORIES_UPDATE,
            Permissions::PROJECT_CATEGORIES_DELETE,
        ];

        foreach ($expected as $permission) {
            $this->assertContains($permission, Permissions::names());
        }

        $this->assertArrayHasKey('Projects', Permissions::groups());
        $this->assertArrayHasKey('Project Categories', Permissions::groups());
        $this->assertCount(8, Permissions::projectOptions());
        $this->assertCount(4, Permissions::projectCategoryOptions());
    }

    public function test_administrator_can_manage_projects_and_categories(): void
    {
        $administrator = $this->userWithRole(Roles::ADMINISTRATOR);
        $project = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);

        $this->assertTrue($administrator->can('viewAny', Project::class));
        $this->assertTrue($administrator->can('update', $project));
        $this->assertTrue($administrator->can('publish', $project));
        $this->assertTrue($administrator->can('delete', $project));

        $category = ProjectCategory::factory()->create();

        $this->assertTrue($administrator->can('viewAny', ProjectCategory::class));
        $this->assertTrue($administrator->can('delete', $category));
    }

    public function test_content_manager_can_publish_projects_but_not_delete_them(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $draft = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);

        $this->assertTrue($manager->can('update', $draft));
        $this->assertTrue($manager->can('publish', $draft));
        $this->assertFalse($manager->can('delete', $draft));
    }

    public function test_editor_may_edit_drafts_but_not_live_projects_or_publish(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $draft = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);
        $published = Project::factory()->published()->create();

        $this->assertTrue($editor->can('update', $draft));
        $this->assertFalse($editor->can('update', $published));
        $this->assertFalse($editor->can('publish', $draft));
        $this->assertFalse($editor->can('unpublish', $published));
    }

    public function test_viewer_has_read_only_access(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $project = Project::factory()->published()->create();

        $this->assertTrue($viewer->can('view', $project));
        $this->assertFalse($viewer->can('create', Project::class));
        $this->assertFalse($viewer->can('update', $project));
        $this->assertFalse($viewer->can('delete', $project));
    }

    public function test_publication_transitions_are_enforced_by_the_policy(): void
    {
        $administrator = $this->userWithRole(Roles::ADMINISTRATOR);
        $draft = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);

        $this->assertTrue($administrator->can('publish', $draft));
        $this->assertFalse($administrator->can('unpublish', $draft));

        $draft->update(['publication_status' => PublicationStatus::Published]);

        $this->assertFalse($administrator->can('publish', $draft->fresh()));
        $this->assertTrue($administrator->can('unpublish', $draft->fresh()));
    }

    public function test_referenced_categories_are_not_deletable(): void
    {
        $category = ProjectCategory::factory()->create();
        Project::factory()->create(['category_id' => $category->id]);

        $this->assertFalse($category->isDeletable());

        $trashedProject = Project::factory()->create(['category_id' => $category->id]);
        $trashedProject->delete();

        $this->assertFalse($category->fresh()->isDeletable());

        $unused = ProjectCategory::factory()->create();

        $this->assertTrue($unused->isDeletable());
    }
}
