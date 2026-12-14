<?php

namespace Database\Seeders;

use App\Models\CommitteeType;
use Illuminate\Database\Seeder;

class CommitteeTypeSeeder extends Seeder
{
    /**
     * @return array<int, array{name: string, sort_order: int}>
     */
    private function types(): array
    {
        return [
            ['name' => 'Audit Committee', 'sort_order' => 10],
            ['name' => 'Nomination & Remuneration Committee', 'sort_order' => 20],
            ['name' => 'Investment & Risk Management Committee', 'sort_order' => 30],
            ['name' => 'CSR & Sustainability Committee', 'sort_order' => 40],
        ];
    }

    /**
     * Re-running never clobbers admin-managed edits made in the panel.
     */
    public function run(): void
    {
        foreach ($this->types() as $details) {
            CommitteeType::firstOrCreate(
                ['name' => $details['name']],
                [
                    'description' => null,
                    'sort_order' => $details['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
