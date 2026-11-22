<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use Database\Seeders\OldSiteProjectSeeder;
use Database\Seeders\ProjectCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OldSiteProjectSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProjectCategorySeeder::class);
        $this->seed(OldSiteProjectSeeder::class);
    }

    public function test_all_old_site_projects_are_seeded_as_drafts(): void
    {
        $this->assertSame(28, Project::query()->count());
        $this->assertSame(0, Project::query()->where('publication_status', PublicationStatus::Published)->count());
        $this->assertSame(28, Project::query()->where('publication_status', PublicationStatus::Draft)->count());
        $this->assertSame(0, Project::query()->whereNotNull('published_at')->count());
    }

    public function test_every_seeded_project_records_its_source(): void
    {
        $withoutSource = Project::query()
            ->whereNull('internal_source_note')
            ->orWhere('internal_source_note', '')
            ->count();

        $this->assertSame(0, $withoutSource);

        Project::query()->each(function (Project $project): void {
            $this->assertStringContainsString(
                OldSiteProjectSeeder::SOURCE_URL,
                (string) $project->internal_source_note,
            );
        });
    }

    public function test_borak_park_valley_keeps_only_the_verified_old_page_fields(): void
    {
        $project = Project::query()->where('slug', 'borak-park-valley')->firstOrFail();

        $this->assertSame('Borak Park Valley', $project->name);
        $this->assertSame('residential', $project->category->slug);
        $this->assertSame('34 & 36 Park Road, Baridhara, Dhaka', $project->address);
        $this->assertSame('16.00', (string) $project->land_area_value);
        $this->assertSame('katha', $project->land_area_unit->value);
        $this->assertSame(24, $project->total_units);
        $this->assertSame(48, $project->parking_spaces);
        $this->assertSame('DOORS', $project->architect);
        $this->assertSame('1262/4/46, 17-01-2012', $project->rajuk_approval_ref);
        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
    }

    public function test_borak_zahir_tower_is_the_commercial_exemplar(): void
    {
        $project = Project::query()->where('slug', 'borak-zahir-tower')->firstOrFail();

        $this->assertSame('commercial', $project->category->slug);
        $this->assertSame('1, Kazi Nazrul Islam Avenue, Dhaka', $project->address);
        $this->assertSame('19.03', (string) $project->land_area_value);
        $this->assertSame(24, $project->floor_count);
        $this->assertSame(4, $project->basement_count);
        $this->assertSame(84, $project->parking_spaces);
        $this->assertSame('Nusrat Jahan', $project->architect);
    }

    public function test_unique_promenade_is_the_only_completed_seed(): void
    {
        $project = Project::query()->where('slug', 'unique-promenade')->firstOrFail();

        $this->assertSame(ProjectStatus::Completed, $project->project_status);
        $this->assertSame(PublicationStatus::Draft, $project->publication_status);
    }

    public function test_name_only_projects_have_no_invented_specs(): void
    {
        $project = Project::query()->where('slug', 'unique-castle')->firstOrFail();

        $this->assertNull($project->address);
        $this->assertNull($project->land_area_value);
        $this->assertNull($project->total_units);
        $this->assertNull($project->architect);
        $this->assertNull($project->short_description);
    }

    public function test_acropolis_is_seeded_only_once_despite_the_duplicate_listing(): void
    {
        $this->assertSame(1, Project::query()->where('slug', 'acropolis')->count());
    }

    public function test_seeding_is_idempotent_and_keeps_admin_edits(): void
    {
        Project::query()->where('slug', 'borak-park-valley')->update(['name' => 'Borak Park Valley (Edited)']);

        $this->seed(OldSiteProjectSeeder::class);

        $this->assertSame(28, Project::query()->count());
        $this->assertSame(
            'Borak Park Valley (Edited)',
            Project::query()->where('slug', 'borak-park-valley')->firstOrFail()->name,
        );
    }

    public function test_seeded_drafts_do_not_appear_on_the_public_listing(): void
    {
        $this->get('/projects')->assertOk();
        $this->assertSame(0, Project::published()->count());
    }
}
