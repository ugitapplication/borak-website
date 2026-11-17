<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectProgressHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectProgressHistory>
 */
class ProjectProgressHistoryFactory extends Factory
{
    protected $model = ProjectProgressHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'project_work_item_id' => null,
            'change_type' => 'manual_progress_updated',
            'work_item_name' => null,
            'old_progress_percentage' => null,
            'new_progress_percentage' => null,
            'old_weight_percentage' => null,
            'new_weight_percentage' => null,
            'old_manual_progress_percentage' => null,
            'new_manual_progress_percentage' => null,
            'old_calculation_mode' => null,
            'new_calculation_mode' => null,
            'remarks' => null,
            'changed_by' => null,
        ];
    }
}
