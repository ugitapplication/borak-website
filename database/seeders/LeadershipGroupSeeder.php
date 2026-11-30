<?php

namespace Database\Seeders;

use App\Models\LeadershipGroup;
use Illuminate\Database\Seeder;

class LeadershipGroupSeeder extends Seeder
{
    /**
     * @return array<string, array{name: string, sort_order: int, is_board: bool}>
     */
    private function groups(): array
    {
        return [
            'board' => ['name' => 'Board of Directors', 'sort_order' => 10, 'is_board' => true],
            'executive' => ['name' => 'Executive Management', 'sort_order' => 20, 'is_board' => false],
            'advisor' => ['name' => 'Advisor', 'sort_order' => 30, 'is_board' => false],
        ];
    }

    /**
     * Seed the three leadership groups. Re-running never clobbers
     * admin-managed edits made in the panel.
     */
    public function run(): void
    {
        foreach ($this->groups() as $slug => $details) {
            LeadershipGroup::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $details['name'],
                    'slug' => $slug,
                    'description' => null,
                    'sort_order' => $details['sort_order'],
                    'is_active' => true,
                    'is_board' => $details['is_board'],
                ],
            );
        }
    }
}
