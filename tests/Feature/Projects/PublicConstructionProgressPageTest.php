<?php

namespace Tests\Feature\Projects;

use App\Enums\ProgressCalculationMode;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicConstructionProgressPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_page_omits_progress_section_when_no_report_exists(): void
    {
        Project::factory()->published()->create([
            'slug' => 'no-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => null,
        ]);

        $this->get('/projects/no-progress')
            ->assertOk()
            ->assertDontSee('Construction progress')
            ->assertDontSee('View construction progress');
    }

    public function test_progress_page_returns_404_when_no_report_exists(): void
    {
        Project::factory()->published()->create([
            'slug' => 'no-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => null,
        ]);

        $this->get('/projects/no-progress/construction-progress')->assertNotFound();
    }

    public function test_valid_manual_progress_shows_detail_section_and_progress_page(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'manual-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 45,
        ]);

        $project->workItems()->create([
            'name' => 'Foundation',
            'progress_percentage' => 100,
            'weight_percentage' => '100.00',
            'display_order' => 0,
        ]);

        $this->get('/projects/manual-progress')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('45%')
            ->assertSee('View construction progress');

        $this->get('/projects/manual-progress/construction-progress')
            ->assertOk()
            ->assertSee('Overall progress')
            ->assertSee('45<small>%</small>', false)
            ->assertSee('Foundation')
            ->assertSee('100%')
            ->assertSee('Completed')
            ->assertSee('Tell us what you are looking for')
            ->assertDontSee('We reply within one working day');
    }

    public function test_completed_project_shows_completion_date_instead_of_progress_bar(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'completed-progress',
            'project_status' => ProjectStatus::Completed,
            'actual_completion_at' => '2026-03-15',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 90,
        ]);

        $project->workItems()->create([
            'name' => 'Framing',
            'progress_percentage' => 50,
            'weight_percentage' => '100.00',
            'display_order' => 0,
        ]);

        $this->get('/projects/completed-progress/construction-progress')
            ->assertOk()
            ->assertSee('90<small>%</small>', false)
            ->assertSee('Completed March 2026')
            ->assertSee('Framing')
            ->assertDontSee('Last updated')
            ->assertDontSee('aria-valuenow="90"');
    }

    public function test_valid_automatic_progress_shows_detail_section_and_progress_page(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'automatic-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Automatic,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '50.00', 'display_order' => 0],
            ['name' => 'Framing', 'progress_percentage' => 50, 'weight_percentage' => '50.00', 'display_order' => 1],
        ]);

        $this->get('/projects/automatic-progress')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('75%')
            ->assertSee('View construction progress');

        $this->get('/projects/automatic-progress/construction-progress')
            ->assertOk()
            ->assertSee('75%')
            ->assertSee('Foundation')
            ->assertSee('Framing');
    }

    public function test_invalid_automatic_configuration_hides_section_and_returns_404(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'invalid-automatic',
            'progress_calculation_mode' => ProgressCalculationMode::Automatic,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Foundation', 'progress_percentage' => 100, 'weight_percentage' => '30.00', 'display_order' => 0],
            ['name' => 'Framing', 'progress_percentage' => 50, 'weight_percentage' => '30.00', 'display_order' => 1],
        ]);

        $this->get('/projects/invalid-automatic')
            ->assertOk()
            ->assertDontSee('Construction progress')
            ->assertDontSee('View construction progress');

        $this->get('/projects/invalid-automatic/construction-progress')->assertNotFound();
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function unavailableProjectStates(): array
    {
        return [
            'draft' => [[
                'publication_status' => PublicationStatus::Draft,
                'published_at' => null,
            ], false],
            'scheduled' => [[
                'publication_status' => PublicationStatus::Published,
                'published_at' => now()->addDay(),
            ], false],
            'deleted' => [[
                'publication_status' => PublicationStatus::Published,
                'published_at' => now(),
            ], true],
        ];
    }

    #[DataProvider('unavailableProjectStates')]
    public function test_progress_page_returns_404_for_unavailable_projects(array $attributes, bool $deleted): void
    {
        $project = Project::factory()->create($attributes);

        if ($deleted) {
            $project->delete();
        }

        $this->get('/projects/'.$project->slug.'/construction-progress')->assertNotFound();
    }

    public function test_progress_page_lists_work_items_in_display_order_and_omits_remarks(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'ordered-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 60,
        ]);

        $project->workItems()->createMany([
            ['name' => 'Framing', 'progress_percentage' => 50, 'remarks' => 'internal note', 'display_order' => 1],
            ['name' => 'Foundation', 'progress_percentage' => 100, 'remarks' => 'private note', 'display_order' => 0],
        ]);

        $this->get('/projects/ordered-progress/construction-progress')
            ->assertOk()
            ->assertSeeInOrder(['Foundation', 'Framing'])
            ->assertDontSee('private note')
            ->assertDontSee('internal note');
    }

    public function test_progress_page_shows_last_updated_date(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'updated-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 30,
        ]);

        $this->get('/projects/updated-progress/construction-progress')
            ->assertOk()
            ->assertSee('Last updated')
            ->assertSee($project->updated_at->format('F j, Y'));
    }

    public function test_progress_page_hides_breadcrumb_on_mobile_and_shows_all_projects_back_link(): void
    {
        Project::factory()->published()->create([
            'slug' => 'breadcrumb-progress',
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 45,
        ]);

        $html = $this->get('/projects/breadcrumb-progress/construction-progress')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="hidden md:block">\s*<nav aria-label="Breadcrumb"/', $html);
        $this->assertMatchesRegularExpression('/<a href="[^"]*\/projects"[^>]*>\s*<span aria-hidden="true">‹<\/span> All projects\s*<\/a>/', $html);
    }
}
