<?php

namespace Tests\Feature\Publishing;

use App\Enums\ProjectStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectSchedulingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
        Carbon::setTestNow('2026-11-18 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_content_manager_can_schedule_a_project_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Future Project',
                'slug' => 'future-project',
                'code' => 'FUT-001',
                'category_id' => (string) $category->getKey(),
                'short_description' => 'A project for the future.',
                'detailed_description' => '<p>Detailed.</p>',
                'project_status' => ProjectStatus::Upcoming->value,
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
                'display_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'future-project')->firstOrFail();

        $this->assertSame(PublicationStatus::Scheduled, $project->publication_status);
        $this->assertSame('2026-11-20 04:30:00', $project->published_at?->utc()->format('Y-m-d H:i:s'));

        $event = $project->publicationEvents()->firstOrFail();

        $this->assertSame(PublicationEventType::Scheduled, $event->event);
        $this->assertSame($manager->getKey(), $event->changed_by);
    }

    public function test_scheduled_project_can_be_rescheduled(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))
            ->for($category, 'category')
            ->create();

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-21 09:15:00',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Scheduled, $project->publication_status);
        $this->assertSame('2026-11-21 03:15:00', $project->published_at?->utc()->format('Y-m-d H:i:s'));

        $event = $project->publicationEvents()->firstOrFail();

        $this->assertSame(PublicationEventType::Rescheduled, $event->event);
        $this->assertSame($manager->getKey(), $event->changed_by);
    }

    public function test_cancelling_a_schedule_returns_the_project_to_draft(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))
            ->for($category, 'category')
            ->create();

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->callTableAction('cancel_schedule', $project)
            ->assertHasNoTableActionErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
        $this->assertNull($project->published_at);
        $this->assertSame(PublicationEventType::Cancelled, $project->publicationEvents()->firstOrFail()->event);
    }

    public function test_scheduled_project_can_be_published_immediately(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->scheduled(Carbon::parse('2026-11-25 04:30:00'))
            ->for($category, 'category')
            ->create();

        $this->actingAs($manager);

        Livewire::test(ListProjects::class)
            ->callTableAction('publish', $project)
            ->assertHasNoTableActionErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertSame('2026-11-18 06:00:00', $project->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(PublicationEventType::Published, $project->publicationEvents()->firstOrFail()->event);
    }

    public function test_editors_cannot_schedule_or_cancel_projects(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $category = ProjectCategory::factory()->create();
        $draft = Project::factory()->for($category, 'category')->create();
        $scheduled = Project::factory()->scheduled(Carbon::parse('2026-11-20 04:30:00'))
            ->for($category, 'category')
            ->create();

        $this->assertFalse($editor->can('schedule', $draft));
        $this->assertFalse($editor->can('cancelSchedule', $scheduled));
        $this->assertFalse($editor->can('publish', $scheduled));
    }

    public function test_scheduling_requires_a_future_datetime(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Past Project',
                'slug' => 'past-project',
                'code' => 'PST-001',
                'category_id' => (string) $category->getKey(),
                'short_description' => 'A project with a past date.',
                'detailed_description' => '<p>Detailed.</p>',
                'project_status' => ProjectStatus::Upcoming->value,
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-17 10:30:00',
                'display_order' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['scheduled_for']);

        $this->assertDatabaseMissing('projects', ['slug' => 'past-project']);
    }
}
