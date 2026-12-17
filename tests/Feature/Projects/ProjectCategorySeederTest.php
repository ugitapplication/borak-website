<?php

namespace Tests\Feature\Projects;

use App\Models\ProjectCategory;
use Database\Seeders\ProjectCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_approved_taxonomy_is_seeded_in_the_agreed_order(): void
    {
        $this->seed(ProjectCategorySeeder::class);

        $categories = ProjectCategory::query()->ordered()->get(['slug', 'name']);

        $this->assertSame(
            ['residential', 'commercial', 'land', 'condominium', 'shopping-retail', 'hospitality', 'mixed-use', 'other'],
            $categories->pluck('slug')->all(),
        );

        $this->assertSame(
            ['Residential', 'Commercial', 'Land', 'Condominium', 'Shopping / Retail', 'Hospitality', 'Mixed-use', 'Other'],
            $categories->pluck('name')->all(),
        );
    }

    public function test_seeding_is_idempotent_and_keeps_admin_edits(): void
    {
        $this->seed(ProjectCategorySeeder::class);
        $this->seed(ProjectCategorySeeder::class);

        $this->assertSame(8, ProjectCategory::query()->count());

        ProjectCategory::query()->where('slug', 'residential')->update(['name' => 'Residential (Edited)']);

        $this->seed(ProjectCategorySeeder::class);

        $this->assertSame(
            'Residential (Edited)',
            ProjectCategory::query()->where('slug', 'residential')->firstOrFail()->name,
        );
    }

    public function test_seeding_keeps_categories_selectable_and_active(): void
    {
        $this->seed(ProjectCategorySeeder::class);

        $this->assertSame(8, ProjectCategory::query()->active()->count());
        $this->assertSame(8, ProjectCategory::query()->count());
    }

    public function test_only_the_land_category_behaves_as_land(): void
    {
        $this->seed(ProjectCategorySeeder::class);

        $this->assertTrue(ProjectCategory::query()->where('slug', 'land')->firstOrFail()->is_land);
        $this->assertSame(1, ProjectCategory::query()->where('is_land', true)->count());
    }
}
