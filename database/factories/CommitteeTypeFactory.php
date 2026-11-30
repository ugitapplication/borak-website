<?php

namespace Database\Factories;

use App\Models\CommitteeType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CommitteeType>
 */
class CommitteeTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::headline($name).' Committee',
            'slug' => Str::slug($name).'-committee',
            'description' => null,
            'sort_order' => fake()->numberBetween(0, 90),
            'is_active' => true,
        ];
    }

    public function audit(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Audit Committee',
            'slug' => 'audit',
            'sort_order' => 10,
        ]);
    }
}
