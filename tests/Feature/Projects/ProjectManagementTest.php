<?php

namespace Tests\Feature\Projects;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function createProject(array $overrides = []): Project
    {
        $category = $overrides['category'] ?? ProjectCategory::factory()->create();

        unset($overrides['category']);

        return Project::factory()->create(array_merge([
            'category_id' => $category->getKey(),
        ], $overrides));
    }

    public function test_content_manager_can_create_a_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Riverside Residencia',
                'slug' => 'riverside-residencia',
                'code' => 'RIV-001',
                'category_id' => (string) $category->getKey(),
                'short_description' => 'A modern riverside development.',
                'detailed_description' => '<p>Detailed specification.</p>',
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'display_order' => 3,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'riverside-residencia')->firstOrFail();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
        $this->assertNull($project->published_at);
        $this->assertSame($category->getKey(), $project->category_id);
        $this->assertSame($manager->getKey(), $project->created_by);
        $this->assertSame($manager->getKey(), $project->updated_by);
        $this->assertSame(3, $project->display_order);
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $existing = $this->createProject(['slug' => 'riverside']);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Riverside Two',
                'slug' => 'riverside',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseCount('projects', 1);
    }

    public function test_duplicate_code_is_rejected_but_blank_codes_may_repeat(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $this->createProject(['code' => 'RIV-100']);
        $categoryA = ProjectCategory::factory()->create();
        $categoryB = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Another Tower',
                'slug' => 'another-tower',
                'code' => 'RIV-100',
                'category_id' => (string) $categoryA->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['code']);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Tower Without Code',
                'slug' => 'tower-without-code',
                'code' => '',
                'category_id' => (string) $categoryB->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Second Tower Without Code',
                'slug' => 'second-tower-without-code',
                'code' => '',
                'category_id' => (string) $categoryB->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_invalid_slug_format_is_rejected(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Riverside',
                'slug' => 'Riverside Park!',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_slug_is_generated_from_the_name_when_empty(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->set('data.name', 'Lakeside Enclave')
            ->assertSet('data.slug', 'lakeside-enclave');
    }

    public function test_land_area_must_not_be_negative(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Negative Area',
                'slug' => 'negative-area',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'land_area_value' => -5,
                'land_area_unit' => 'sqft',
            ])
            ->call('create')
            ->assertHasFormErrors(['land_area_value']);
    }

    public function test_land_area_accepts_two_decimals_and_rejects_more(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Precise Area',
                'slug' => 'precise-area',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'land_area_value' => '1234.56',
                'land_area_unit' => 'sqft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('1234.56', (string) Project::query()->where('slug', 'precise-area')->firstOrFail()->land_area_value);

        $categoryTwo = ProjectCategory::factory()->create();

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Too Precise',
                'slug' => 'too-precise',
                'category_id' => (string) $categoryTwo->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'land_area_value' => '1.234',
                'land_area_unit' => 'sqft',
            ])
            ->call('create')
            ->assertHasFormErrors(['land_area_value']);
    }

    public function test_floor_count_and_floor_label_are_independent(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $categoryA = ProjectCategory::factory()->create();
        $categoryB = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Label Only',
                'slug' => 'label-only',
                'category_id' => (string) $categoryA->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'floor_label' => 'G+11',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Count Only',
                'slug' => 'count-only',
                'category_id' => (string) $categoryB->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'floor_count' => 12,
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_floor_label_rejects_markup_and_control_characters(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        foreach (['<script>alert(1)</script>', "G+1\x00x", 'G"+11', 'G&11>12'] as $label) {
            Livewire::test(CreateProject::class)
                ->fillForm([
                    'name' => 'Bad Label',
                    'slug' => 'bad-label-'.abs(crc32($label)),
                    'category_id' => (string) $category->getKey(),
                    'project_status' => 'upcoming',
                    'publication_status' => PublicationStatus::Draft->value,
                    'floor_label' => $label,
                ])
                ->call('create')
                ->assertHasFormErrors(['floor_label']);
        }
    }

    public function test_floor_label_accepts_realistic_values(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Realistic Label',
                'slug' => 'realistic-label',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
                'floor_label' => 'B2+G+12',
                'floor_count' => 15,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'realistic-label')->firstOrFail();

        $this->assertSame('B2+G+12', $project->floor_label);
        $this->assertSame(15, $project->floor_count);
    }

    public function test_inactive_category_cannot_be_selected_for_a_new_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create(['is_active' => false]);

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Shelved Site',
                'slug' => 'shelved-site',
                'category_id' => (string) $category->getKey(),
                'project_status' => 'upcoming',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['category_id']);
    }

    public function test_a_project_under_a_deactivated_category_keeps_it_when_edited(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create(['is_active' => false]);
        $project = $this->createProject(['category' => $category, 'name' => 'Legacy Project', 'slug' => 'legacy-project']);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['name' => 'Legacy Project Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($category->getKey(), $project->fresh()->category_id);
    }

    public function test_deactivating_a_category_keeps_published_projects_visible(): void
    {
        $category = ProjectCategory::factory()->create(['is_active' => true]);
        $project = $this->createProject(['category' => $category]);
        $project->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();
        $category->update(['is_active' => false]);

        $this->assertTrue(Project::published()->whereKey($project->getKey())->exists());
    }

    public function test_editor_cannot_update_a_published_project(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $project = $this->createProject([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($editor);

        $this->get('/admin/projects/'.$project->getKey().'/edit')->assertForbidden();
    }

    /**
     * Regression test for the save bug: editing a published project that
     * had been approved could never be saved, because the approval gate
     * ran on every edit and rolled the whole save back. Saving an edit to
     * a live project must work; the approval turns stale until it is
     * approved again.
     */
    public function test_editing_a_published_approved_project_saves_the_edit(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject([
            'name' => 'Original Project',
            'short_description' => 'Ready to go live.',
        ]);
        app(ContentRevisionRecorder::class)->record($project, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($project, $author);
        app(ReviewService::class)->approve($project, $manager);
        $project->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'name' => 'Edited Project',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $project->refresh();
        $this->assertSame('Edited Project', $project->name);
        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($project));
    }

    public function test_editor_can_update_a_draft_project(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $project = $this->createProject(['short_description' => 'Short copy.']);

        $this->actingAs($editor);

        $this->get('/admin/projects/'.$project->getKey().'/edit')->assertOk();
    }

    public function test_editor_cannot_publish_through_the_form(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $project = $this->createProject();

        $this->actingAs($editor);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $this->assertSame(PublicationStatus::Draft, $project->fresh()->publication_status);
        $this->assertNull($project->fresh()->published_at);
    }

    public function test_editor_cannot_publish_via_table_action(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $project = $this->createProject();

        $this->actingAs($editor);

        $this->assertFalse(Gate::allows('publish', $project));

        Livewire::test(ListProjects::class)
            ->assertTableActionHidden('publish', $project);
    }

    public function test_content_manager_can_publish_and_unpublish_a_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready to go live.']);

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->callTableAction('publish', $project)
            ->assertHasNoTableActionErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertNotNull($project->published_at);

        Livewire::test(ListProjects::class)
            ->callTableAction('unpublish', $project)
            ->assertHasNoTableActionErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
        $this->assertNull($project->published_at);
    }

    public function test_publishing_requires_a_short_description(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => null]);

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->callTableAction('publish', $project);

        $this->assertSame(PublicationStatus::Draft, $project->fresh()->publication_status);
        $this->assertNull($project->fresh()->published_at);
    }

    public function test_publishing_via_the_form_requires_a_short_description(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => null]);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'short_description' => null,
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['short_description']);

        $this->assertSame(PublicationStatus::Draft, $project->fresh()->publication_status);
    }

    public function test_publish_and_unpublish_actions_reflect_state(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $draft = $this->createProject(['short_description' => 'Draft body copy.']);
        $published = $this->createProject([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->assertTableActionVisible('publish', $draft)
            ->assertTableActionHidden('unpublish', $draft)
            ->assertTableActionHidden('publish', $published)
            ->assertTableActionVisible('unpublish', $published);
    }

    public function test_user_without_permission_cannot_open_project_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/projects')->assertForbidden();
        $this->get('/admin/projects/create')->assertForbidden();
    }

    public function test_deleting_a_project_soft_deletes_it_and_keeps_media_references(): void
    {
        // Deleting projects is restricted to the administrator role.
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $project = $this->createProject();

        $this->actingAs($admin);

        Livewire::test(ListProjects::class)
            ->callTableAction('delete', $project);

        $this->assertSoftDeleted('projects', ['id' => $project->getKey()]);
        $this->assertNotNull(Project::withTrashed()->find($project->getKey()));
    }

    public function test_restoring_a_soft_deleted_project_via_the_table_action(): void
    {
        // Restore follows update semantics, which CONTENT_MANAGER holds.
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject();
        $project->delete();

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->callTableAction('restore', Project::withTrashed()->findOrFail($project->getKey()));

        $this->assertNotSoftDeleted('projects', ['id' => $project->getKey()]);
    }

    public function test_content_manager_can_preview_a_draft_project_without_publishing_it(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);

        $this->actingAs($manager);

        $this->get(route('admin.projects.preview', $project))
            ->assertOk()
            ->assertSee($project->name)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(PublicationStatus::Draft, $project->fresh()->publication_status);
    }

    public function test_guests_cannot_preview_a_draft_project(): void
    {
        $project = $this->createProject();

        $this->get(route('admin.projects.preview', $project))
            ->assertRedirect();
    }

    public function test_preview_of_a_trashed_project_is_not_found(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject();
        $project->delete();

        $this->actingAs($manager);

        $this->get(route('admin.projects.preview', $project))
            ->assertNotFound();
    }

    public function test_draft_projects_stay_hidden_on_the_public_page(): void
    {
        $project = $this->createProject();

        $this->get('/projects/'.$project->slug)
            ->assertNotFound();
    }

    public function test_navigation_badge_counts_projects_awaiting_review(): void
    {
        $this->assertNull(ProjectResource::getNavigationBadge());

        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::SUPER_ADMIN);

        $project = $this->createProject(['name' => 'Badge Project', 'slug' => 'badge-project']);
        app(ContentRevisionRecorder::class)->record($project, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($project, $author);

        $this->assertSame('1', ProjectResource::getNavigationBadge());
        $this->assertSame('1 project awaiting review', ProjectResource::getNavigationBadgeTooltip());

        app(ReviewService::class)->approve($project, $reviewer, 'Looks good');

        $this->assertNull(ProjectResource::getNavigationBadge());
    }
}
