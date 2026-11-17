<?php

namespace Tests\Feature\Projects;

use App\Domain\Projects\Services\ConstructionProgressCalculator;
use App\Enums\ProgressCalculationMode;
use App\Filament\Resources\Projects\Concerns\PreparesProjectData;
use App\Models\Project;
use App\Models\ProjectProgressHistory;
use App\Models\ProjectWorkItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConstructionProgressManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeAutomaticProject(): Project
    {
        return Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Automatic,
        ]);
    }

    public function test_manual_mode_returns_saved_manual_percentage(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 63,
        ]);

        $this->assertSame(63, app(ConstructionProgressCalculator::class)->overall($project));
    }

    public function test_manual_mode_returns_null_when_no_percentage_is_set(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => null,
        ]);

        $this->assertNull(app(ConstructionProgressCalculator::class)->overall($project));
    }

    public function test_manual_mode_ignores_missing_work_item_weights(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 80,
        ]);

        $project->workItems()->create([
            'name' => 'Unweighted item',
            'progress_percentage' => 42,
            'weight_percentage' => null,
            'display_order' => 0,
        ]);

        $this->assertSame(80, app(ConstructionProgressCalculator::class)->overall($project));
    }

    public function test_automatic_mode_returns_weighted_average(): void
    {
        $project = $this->makeAutomaticProject();

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '40.00', 'display_order' => 0],
            ['name' => 'Framing', 'progress_percentage' => 50, 'weight_percentage' => '60.00', 'display_order' => 1],
        ]);

        $this->assertSame(70, app(ConstructionProgressCalculator::class)->overall($project));
    }

    public function test_automatic_mode_rounds_half_up(): void
    {
        $project = $this->makeAutomaticProject();

        $project->workItems()->createMany([
            ['name' => 'First', 'progress_percentage' => 50, 'weight_percentage' => '50.00', 'display_order' => 0],
            ['name' => 'Second', 'progress_percentage' => 51, 'weight_percentage' => '50.00', 'display_order' => 1],
        ]);

        $this->assertSame(51, app(ConstructionProgressCalculator::class)->overall($project));
    }

    public function test_automatic_mode_requires_the_total_weight_to_equal_exactly_100_percent(): void
    {
        $project = $this->makeAutomaticProject();

        $project->workItems()->createMany([
            ['name' => 'First', 'progress_percentage' => 100, 'weight_percentage' => '30.00', 'display_order' => 0],
            ['name' => 'Second', 'progress_percentage' => 100, 'weight_percentage' => '30.00', 'display_order' => 1],
        ]);

        $this->expectException(ValidationException::class);

        app(ConstructionProgressCalculator::class)->overall($project);
    }

    public function test_automatic_mode_requires_a_weight_on_every_active_work_item(): void
    {
        $project = $this->makeAutomaticProject();

        $project->workItems()->createMany([
            ['name' => 'First', 'progress_percentage' => 100, 'weight_percentage' => '100.00', 'display_order' => 0],
            ['name' => 'Missing weight', 'progress_percentage' => 50, 'weight_percentage' => null, 'display_order' => 1],
        ]);

        $this->expectException(ValidationException::class);

        app(ConstructionProgressCalculator::class)->overall($project);
    }

    public function test_soft_deleted_work_items_are_ignored_by_automatic_calculation(): void
    {
        $project = $this->makeAutomaticProject();

        $first = $project->workItems()->create([
            'name' => 'First', 'progress_percentage' => 100, 'weight_percentage' => '50.00', 'display_order' => 0,
        ]);
        $second = $project->workItems()->create([
            'name' => 'Second', 'progress_percentage' => 100, 'weight_percentage' => '50.00', 'display_order' => 1,
        ]);

        $second->delete();

        $this->expectException(ValidationException::class);

        app(ConstructionProgressCalculator::class)->overall($project);
    }

    public function test_work_item_status_is_derived_from_progress_percentage(): void
    {
        $this->assertSame('Not Started', (new ProjectWorkItem(['progress_percentage' => 0]))->status());
        $this->assertSame('In Progress', (new ProjectWorkItem(['progress_percentage' => 1]))->status());
        $this->assertSame('In Progress', (new ProjectWorkItem(['progress_percentage' => 99]))->status());
        $this->assertSame('Completed', (new ProjectWorkItem(['progress_percentage' => 100]))->status());
    }

    public function test_switching_to_automatic_and_back_preserves_the_manual_percentage(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 55,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '100.00', 'display_order' => 0],
        ]);

        $project->update(['progress_calculation_mode' => ProgressCalculationMode::Automatic]);

        $this->assertSame(55, $project->fresh()->manual_progress_percentage);
        $this->assertSame(100, app(ConstructionProgressCalculator::class)->overall($project->fresh()));

        $project->update(['progress_calculation_mode' => ProgressCalculationMode::Manual]);

        $this->assertSame(55, app(ConstructionProgressCalculator::class)->overall($project->fresh()));
    }

    public function test_public_page_shows_overall_progress_and_breakdown_for_published_projects(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'progress-project',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 45,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '100.00', 'remarks' => 'private note', 'display_order' => 0],
            ['name' => 'Framing', 'progress_percentage' => 10, 'weight_percentage' => null, 'display_order' => 1],
        ]);

        $this->get('/projects/progress-project')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('45%')
            ->assertSee('Foundation')
            ->assertSee('Framing')
            ->assertSee('Completed')
            ->assertSee('In Progress')
            ->assertDontSee('private note');
    }

    public function test_public_page_shows_the_derived_value_in_automatic_mode(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'automatic-progress-project',
            'progress_calculation_mode' => ProgressCalculationMode::Automatic,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '50.00', 'display_order' => 0],
            ['name' => 'Framing', 'progress_percentage' => 50, 'weight_percentage' => '50.00', 'display_order' => 1],
        ]);

        $this->get('/projects/automatic-progress-project')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('75%');
    }

    public function test_progress_section_is_omitted_when_unconfigured(): void
    {
        Project::factory()->published()->create([
            'slug' => 'unconfigured-progress-project',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => null,
        ]);

        $this->get('/projects/unconfigured-progress-project')
            ->assertOk()
            ->assertDontSee('Construction progress');
    }

    public function test_progress_changes_are_recorded_in_the_history_table(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 30,
        ]);

        $actor = User::factory()->create();

        $stub = new class
        {
            use PreparesProjectData;

            public function extract(array $data): array
            {
                return $this->extractProgressData($data);
            }

            public function sync(Project $project, User $actor): void
            {
                $this->syncProjectProgress($project, $actor);
            }
        };

        $stub->extract([
            'progress_calculation_mode' => 'automatic',
            'work_items' => [
                ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '50.00', 'display_order' => 0],
                ['name' => 'Framing', 'progress_percentage' => 50, 'weight_percentage' => '50.00', 'display_order' => 1],
            ],
        ]);

        $stub->sync($project, $actor);

        $this->assertSame(2, ProjectWorkItem::query()->where('project_id', $project->getKey())->count());

        $types = ProjectProgressHistory::query()
            ->where('project_id', $project->getKey())
            ->pluck('change_type')
            ->all();

        $this->assertContains('mode_changed', $types);
        $this->assertSame(2, count(array_keys($types, 'work_item_created', true)));
        $this->assertSame('automatic', ProjectProgressHistory::query()->where('project_id', $project->getKey())->where('change_type', 'mode_changed')->value('new_calculation_mode'));
    }

    public function test_manual_percentage_updates_are_recorded_in_the_history_table(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 30,
        ]);

        $actor = User::factory()->create();

        $stub = new class
        {
            use PreparesProjectData;

            public function extract(array $data): array
            {
                return $this->extractProgressData($data);
            }

            public function sync(Project $project, User $actor): void
            {
                $this->syncProjectProgress($project, $actor);
            }
        };

        $stub->extract([
            'progress_calculation_mode' => 'manual',
            'manual_progress_percentage' => 75,
            'work_items' => [],
        ]);

        $stub->sync($project, $actor);

        $this->assertDatabaseHas('project_progress_histories', [
            'project_id' => $project->getKey(),
            'change_type' => 'manual_progress_updated',
            'old_manual_progress_percentage' => 30,
            'new_manual_progress_percentage' => 75,
            'changed_by' => $actor->getKey(),
        ]);
    }
}
