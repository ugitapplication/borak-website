<?php

namespace Database\Factories;

use App\Enums\JobType;
use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only — never seeded into a real database. The jobs
 * table ships empty; HR adds real roles from the admin.
 *
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->jobTitle(),
            'department' => $this->faker->randomElement(['Engineering', 'Sales', 'Design', 'Finance', 'Human Resources']),
            'location' => $this->faker->randomElement(['Banani, Dhaka', 'Gulshan, Dhaka', 'Uttara, Dhaka']),
            'type' => $this->faker->randomElement(JobType::values()),
            'experience' => $this->faker->randomElement(['1–3 years', '3–5 years', '5+ years']),
            'salary_min' => $this->faker->optional(0.6)->numberBetween(40000, 80000),
            'salary_max' => $this->faker->optional(0.6)->numberBetween(90000, 150000),
            'summary' => $this->faker->sentence(12),
            'responsibilities' => implode("\n", $this->faker->sentences(3)),
            'requirements' => implode("\n", $this->faker->sentences(3)),
            'nice_to_have' => implode("\n", $this->faker->sentences(2)),
            'vacancies' => $this->faker->numberBetween(1, 3),
            'deadline' => $this->faker->optional(0.7)->dateTimeBetween('+1 week', '+2 months'),
            'is_published' => true,
            'is_open' => true,
            'sort_order' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => ['is_open' => false]);
    }

    public function pastDeadline(): static
    {
        return $this->state(fn (array $attributes): array => ['deadline' => now()->subWeek()->toDateString()]);
    }

    public function withoutSalary(): static
    {
        return $this->state(fn (array $attributes): array => ['salary_min' => null, 'salary_max' => null]);
    }
}
