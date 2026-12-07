<?php

namespace Database\Factories;

use App\Enums\JobApplicationStatus;
use App\Models\JobApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only — never seeded into a real database.
 *
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'phone' => '+8801'.$this->faker->numerify('#########'),
            'current_role' => $this->faker->optional()->jobTitle(),
            'current_company' => $this->faker->optional()->company(),
            'experience_years' => $this->faker->optional()->randomFloat(1, 0, 15),
            'expected_salary' => $this->faker->optional()->numberBetween(40000, 120000),
            'notice_period' => $this->faker->optional()->randomElement(['Immediate', '1 week', '2 weeks', '1 month']),
            'profile_url' => $this->faker->optional()->url(),
            'cover_note' => $this->faker->optional()->sentence(10),
            'cv_path' => 'job-applications/test/cv.pdf',
            'cv_original_name' => 'cv.pdf',
            'cv_size' => 102400,
            'consent' => true,
            'status' => JobApplicationStatus::New,
        ];
    }

    public function reviewed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => JobApplicationStatus::Reviewed]);
    }
}
