<?php

namespace Database\Factories;

use App\Enums\CareerContentType;
use App\Models\CareerContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only — never seeded into a real database. The
 * career_contents table ships empty; HR writes the copy.
 *
 * @extends Factory<CareerContent>
 */
class CareerContentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CareerContentType::Principle,
            'title' => $this->faker->sentence(4),
            'body' => $this->faker->paragraph(),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function benefit(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => CareerContentType::Benefit]);
    }

    public function faq(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => CareerContentType::Faq]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
