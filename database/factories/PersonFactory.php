<?php

namespace Database\Factories;

use App\Enums\LeadershipType;
use App\Enums\PublicationStatus;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    protected $model = Person::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position_title' => 'Director',
            'leadership_type' => LeadershipType::Board,
            'bio' => fake()->paragraph(),
            'photo_media_id' => null,
            'display_order' => fake()->numberBetween(0, 20),
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function board(): static
    {
        return $this->state(fn (): array => [
            'leadership_type' => LeadershipType::Board,
            'position_title' => 'Director',
        ]);
    }

    public function executive(): static
    {
        return $this->state(fn (): array => [
            'leadership_type' => LeadershipType::Executive,
            'position_title' => 'General Manager',
        ]);
    }
}
