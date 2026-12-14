<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Committee;
use App\Models\CommitteeType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Committee>
 */
class CommitteeFactory extends Factory
{
    protected $model = Committee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::headline($name).' Committee',
            'slug' => Str::slug($name).'-committee-'.fake()->unique()->numberBetween(1000, 9999),
            'committee_type_id' => CommitteeType::query()->where('name', 'Audit Committee')->first()?->getKey()
                ?? CommitteeType::factory()->audit()->create()->getKey(),
            'charter' => fake()->paragraph(),
            'chair_person_id' => null,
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
}
