<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\LeadershipGroup;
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
        return $this->state(fn (): array => ['position_title' => 'Director'])
            ->afterCreating(fn (Person $person): bool => $this->attachGroup($person, 'board'));
    }

    public function executive(): static
    {
        return $this->state(fn (): array => ['position_title' => 'General Manager'])
            ->afterCreating(fn (Person $person): bool => $this->attachGroup($person, 'executive'));
    }

    /**
     * Attach the person to one team as their primary membership. The
     * sync replaces any membership an earlier state attached, so the
     * last team state applied wins — a plain factory person belongs to
     * no team at all.
     */
    private function attachGroup(Person $person, string $slug): bool
    {
        $group = LeadershipGroup::query()->where('slug', $slug)->first()
            ?? LeadershipGroup::factory()->{$slug}()->create();

        $person->groups()->sync([
            $group->getKey() => [
                'designation' => null,
                'display_order' => $person->display_order,
                'is_primary' => true,
            ],
        ]);

        return true;
    }
}
