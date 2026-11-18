<?php

namespace Database\Factories;

use App\Enums\OfficeType;
use App\Models\Office;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Office>
 */
class OfficeFactory extends Factory
{
    protected $model = Office::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_setting_id' => SiteSetting::factory(),
            'name' => fake()->company(),
            'type' => OfficeType::Registered->value,
            'address' => fake()->address(),
            'phone' => fake()->numerify('+8801########'),
            'email' => fake()->safeEmail(),
            'business_hours' => fake()->optional()->sentence(4),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'is_primary' => false,
            'is_active' => true,
            'display_order' => 0,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (): array => ['is_primary' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function corporate(): static
    {
        return $this->state(fn (): array => ['type' => OfficeType::Corporate->value]);
    }

    public function branch(): static
    {
        return $this->state(fn (): array => ['type' => OfficeType::Branch->value]);
    }

    public function ordered(int $order): static
    {
        return $this->state(fn (): array => ['display_order' => $order]);
    }
}
