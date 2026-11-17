<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectWorkItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectWorkItem>
 */
class ProjectWorkItemFactory extends Factory
{
    protected $model = ProjectWorkItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->sentence(3),
            'progress_percentage' => 0,
            'weight_percentage' => null,
            'remarks' => fake()->optional()->sentence(),
            'display_order' => 0,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['progress_percentage' => 100]);
    }
}
