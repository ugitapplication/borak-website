<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

class ProjectSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_slug_must_be_unique(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        Project::factory()->create([
            'category_id' => $category->id,
            'slug' => 'same-slug',
        ]);

        try {
            Project::factory()->create([
                'category_id' => $category->id,
                'slug' => 'same-slug',
            ]);

            $this->fail('Expected a unique constraint violation for a duplicate project slug.');
        } catch (Throwable $exception) {
            $this->assertInstanceOf(QueryException::class, $exception);
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }
    }

    public function test_project_code_is_nullable_but_unique_when_present(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'residential']);

        Project::factory()->create(['category_id' => $category->id, 'code' => null]);
        Project::factory()->create(['category_id' => $category->id, 'code' => null]);

        Project::factory()->create(['category_id' => $category->id, 'code' => 'BORAK-001']);

        try {
            Project::factory()->create(['category_id' => $category->id, 'code' => 'BORAK-001']);

            $this->fail('Expected a unique constraint violation for a duplicate project code.');
        } catch (Throwable $exception) {
            $this->assertInstanceOf(QueryException::class, $exception);
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }
    }

    public function test_projects_require_an_existing_category(): void
    {
        $this->expectException(QueryException::class);

        Project::factory()->create(['category_id' => 999999]);
    }

    public function test_projects_soft_delete_and_keep_the_row_for_restore(): void
    {
        $project = Project::factory()->create();

        $project->delete();

        $projectId = $project->id;

        $this->assertTrue($project->fresh()->trashed());
        $this->assertSoftDeleted('projects', ['id' => $projectId]);
        $this->assertNull(Project::query()->find($projectId));
        $this->assertNotNull(Project::query()->withTrashed()->find($projectId));
    }

    public function test_published_projects_have_a_timestamp_and_drafts_do_not(): void
    {
        $draft = Project::factory()->create(['publication_status' => PublicationStatus::Draft]);

        $this->assertNull($draft->published_at);

        $draft->update(['publication_status' => PublicationStatus::Published]);

        $this->assertNotNull($draft->fresh()->published_at);

        $draft->fresh()->update(['publication_status' => PublicationStatus::Draft]);

        $this->assertNull($draft->fresh()->published_at);

        $published = Project::factory()->published()->create();

        $this->assertSame(PublicationStatus::Published, $published->publication_status);
        $this->assertNotNull($published->published_at);
    }

    public function test_slugs_are_normalised_on_assignment(): void
    {
        $category = ProjectCategory::factory()->create(['slug' => 'Shopping / Retail']);

        $this->assertSame('shopping-retail', $category->fresh()->slug);

        $project = Project::factory()->create([
            'category_id' => $category->id,
            'slug' => 'The  Skyline  Residences!',
        ]);

        $this->assertSame('the-skyline-residences', $project->fresh()->slug);
    }

    public function test_land_area_keeps_its_numeric_value_and_explicit_unit(): void
    {
        $project = Project::factory()->create([
            'land_area_value' => '1234.56',
            'land_area_unit' => LandAreaUnit::Katha,
        ]);

        $this->assertSame('1234.56', $project->fresh()->land_area_value);
        $this->assertSame(LandAreaUnit::Katha, $project->fresh()->land_area_unit);

        $project->update(['land_area_value' => 0.75, 'land_area_unit' => LandAreaUnit::Acre]);

        $this->assertSame('0.75', $project->fresh()->land_area_value);
        $this->assertSame(LandAreaUnit::Acre, $project->fresh()->land_area_unit);
    }

    public function test_floor_count_and_floor_label_are_independent(): void
    {
        $project = Project::factory()->create([
            'floor_count' => 10,
            'floor_label' => 'B2+G+12',
        ]);

        $this->assertSame(10, $project->fresh()->floor_count);
        $this->assertSame('B2+G+12', $project->fresh()->floor_label);

        $project->update(['floor_count' => null, 'floor_label' => 'G+11']);

        $this->assertNull($project->fresh()->floor_count);
        $this->assertSame('G+11', $project->fresh()->floor_label);
    }

    public function test_media_reference_sort_order_defaults_to_zero(): void
    {
        $media = Media::factory()->create();

        MediaReference::create([
            'media_id' => $media->id,
            'referenceable_type' => Project::class,
            'referenceable_id' => 1,
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $reference = MediaReference::query()
            ->where('referenceable_type', Project::class)
            ->where('referenceable_id', 1)
            ->firstOrFail();

        $this->assertSame(0, $reference->sort_order);
    }

    public function test_project_status_is_cast_to_the_backed_enum(): void
    {
        $project = Project::factory()->create(['project_status' => ProjectStatus::Ongoing]);

        $this->assertSame(ProjectStatus::Ongoing, $project->fresh()->project_status);
    }
}
