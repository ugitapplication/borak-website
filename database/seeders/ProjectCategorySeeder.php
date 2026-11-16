<?php

namespace Database\Seeders;

use App\Models\ProjectCategory;
use Illuminate\Database\Seeder;

class ProjectCategorySeeder extends Seeder
{
    /**
     * @return array<string, array{name: string, sort_order: int}>
     */
    private function categories(): array
    {
        return [
            'residential' => ['name' => 'Residential', 'sort_order' => 10],
            'commercial' => ['name' => 'Commercial', 'sort_order' => 20],
            'shopping-retail' => ['name' => 'Shopping / Retail', 'sort_order' => 30],
            'hospitality' => ['name' => 'Hospitality', 'sort_order' => 40],
            'mixed-use' => ['name' => 'Mixed-use', 'sort_order' => 50],
            'other' => ['name' => 'Other', 'sort_order' => 99],
        ];
    }

    /**
     * Seed the six approved project categories. Re-running never clobbers
     * admin-managed edits made in the panel.
     */
    public function run(): void
    {
        foreach ($this->categories() as $slug => $details) {
            ProjectCategory::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $details['name'],
                    'slug' => $slug,
                    'description' => null,
                    'sort_order' => $details['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
