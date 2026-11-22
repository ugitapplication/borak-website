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
            // Added in Phase 0 (plan §8 Q11 default, per HASAN 2026-11-22):
            // Land and Condominium are project types the company sells.
            // Sales still to confirm the full list; categories remain
            // editable/deletable from admin afterwards.
            'land' => ['name' => 'Land', 'sort_order' => 30],
            'condominium' => ['name' => 'Condominium', 'sort_order' => 40],
            'shopping-retail' => ['name' => 'Shopping / Retail', 'sort_order' => 50],
            'hospitality' => ['name' => 'Hospitality', 'sort_order' => 60],
            'mixed-use' => ['name' => 'Mixed-use', 'sort_order' => 70],
            'other' => ['name' => 'Other', 'sort_order' => 99],
        ];
    }

    /**
     * Seed the eight approved project categories. Re-running never clobbers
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
