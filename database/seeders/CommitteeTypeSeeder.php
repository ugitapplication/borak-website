<?php

namespace Database\Seeders;

use App\Models\CommitteeType;
use Illuminate\Database\Seeder;

class CommitteeTypeSeeder extends Seeder
{
    /**
     * @return array<string, array{name: string, sort_order: int}>
     */
    private function types(): array
    {
        return [
            'audit' => ['name' => 'Audit Committee', 'sort_order' => 10],
            'nomination-remuneration' => ['name' => 'Nomination & Remuneration Committee', 'sort_order' => 20],
            'investment-risk' => ['name' => 'Investment & Risk Management Committee', 'sort_order' => 30],
            'csr-sustainability' => ['name' => 'CSR & Sustainability Committee', 'sort_order' => 40],
        ];
    }

    /**
     * Seed the four committee types. Re-running never clobbers
     * admin-managed edits made in the panel.
     */
    public function run(): void
    {
        foreach ($this->types() as $slug => $details) {
            CommitteeType::firstOrCreate(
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
