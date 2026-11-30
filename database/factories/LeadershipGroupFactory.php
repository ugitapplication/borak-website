<?php

namespace Database\Factories;

use App\Models\LeadershipGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LeadershipGroup>
 */
class LeadershipGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::headline($name),
            'slug' => Str::slug($name),
            'description' => null,
            'sort_order' => fake()->numberBetween(0, 90),
            'is_active' => true,
            'is_board' => false,
        ];
    }

    public function board(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Board of Directors',
            'slug' => 'board',
            'sort_order' => 10,
            'is_board' => true,
        ]);
    }

    public function executive(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Executive Management',
            'slug' => 'executive',
            'sort_order' => 20,
        ]);
    }

    public function advisor(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Advisor',
            'slug' => 'advisor',
            'sort_order' => 30,
        ]);
    }
}
