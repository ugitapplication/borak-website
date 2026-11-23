<?php

namespace Tests\Feature\Publishing;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\ListCommittees;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\InvestorDocument;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Publishing\PublicationService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PublicationActionsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function createProject(array $overrides = []): Project
    {
        $category = ProjectCategory::factory()->create();

        return Project::factory()->create(array_merge([
            'category_id' => $category->getKey(),
        ], $overrides));
    }

    public function test_service_publishes_a_ready_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready to go live.']);

        $this->actingAs($manager);

        app(PublicationService::class)->publish($project, $manager);

        $project->refresh();

        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertNotNull($project->published_at);
    }

    public function test_service_blocks_publishing_a_project_without_a_short_description(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => null]);

        $this->actingAs($manager);

        $this->expectException(ValidationException::class);

        app(PublicationService::class)->publish($project, $manager);
    }

    public function test_service_unpublishes_a_published_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready.']);
        $project->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();

        $this->actingAs($manager);

        app(PublicationService::class)->unpublish($project, $manager);

        $project->refresh();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
        $this->assertNull($project->published_at);
    }

    public function test_readiness_reports_an_unapproved_document_as_blocked_for_a_non_approver(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $document = InvestorDocument::factory()->create();

        $blockers = app(PublicationService::class)->readiness($document, $editor);

        $this->assertNotEmpty($blockers);
    }

    public function test_readiness_reports_an_unapproved_document_as_ready_for_an_approver(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $document = InvestorDocument::factory()->create();

        $blockers = app(PublicationService::class)->readiness($document, $manager);

        $this->assertSame([], $blockers);
    }

    public function test_edit_page_publish_header_action_publishes_a_ready_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready to go live.']);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->callAction('publish')
            ->assertHasNoErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertNotNull($project->published_at);
    }

    public function test_edit_page_publish_header_action_is_blocked_without_a_short_description(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => null]);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->callAction('publish')
            ->assertHasNoErrors();

        $this->assertSame(PublicationStatus::Draft, $project->fresh()->publication_status);
        $this->assertNull($project->fresh()->published_at);
    }

    public function test_edit_page_unpublish_header_action_returns_a_project_to_draft(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready.']);
        $project->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->callAction('unpublish')
            ->assertHasNoErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
        $this->assertNull($project->published_at);
    }

    public function test_edit_page_shows_the_publishing_status_panel_for_a_ready_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => 'Ready to go live.']);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->assertSee('Publishing status')
            ->assertSee('Ready to publish');
    }

    public function test_edit_page_panel_shows_the_blocker_for_an_unready_project(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = $this->createProject(['short_description' => null]);

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->assertSee('Publishing status')
            ->assertSee('Blocked: Add a short description before publishing.');
    }

    public function test_create_page_does_not_show_the_publishing_status_panel(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->assertDontSee('Publishing status');
    }

    public function test_unpublish_action_is_labelled_unpublish_on_every_list(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->assertTableActionHasLabel('unpublish', 'Unpublish');

        Livewire::test(ListProjects::class)
            ->assertTableActionHasLabel('unpublish', 'Unpublish');

        Livewire::test(ListPeople::class)
            ->assertTableActionHasLabel('unpublish', 'Unpublish');

        Livewire::test(ListInvestorDocuments::class)
            ->assertTableActionHasLabel('unpublish', 'Unpublish');

        Livewire::test(ListCommittees::class)
            ->assertTableActionHasLabel('unpublish', 'Unpublish');
    }

    public function test_every_create_and_edit_page_keeps_its_save_bar_sticky(): void
    {
        $files = File::allFiles(app_path('Filament/Resources'));

        $pageClasses = [];

        foreach ($files as $file) {
            $filename = $file->getFilename();

            if (! str_starts_with($filename, 'Create') && ! str_starts_with($filename, 'Edit')) {
                continue;
            }

            // The visual editor is its own full-screen page, not a form.
            if ($filename === 'EditPageVisually.php') {
                continue;
            }

            $pageClasses[] = 'App\\Filament\\Resources\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        }

        $this->assertNotEmpty($pageClasses);

        foreach ($pageClasses as $pageClass) {
            $this->assertTrue(
                $pageClass::$formActionsAreSticky,
                $pageClass.' should keep its form actions sticky.',
            );
        }
    }
}
