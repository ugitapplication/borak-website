<?php

namespace Database\Factories;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->sentence(4);

        return [
            'category_id' => ProjectCategory::factory(),
            'type' => ProjectType::Apartment,
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'code' => (string) fake()->unique()->numberBetween(1000, 9999),
            'short_description' => fake()->sentence(12),
            'detailed_description' => '<p>'.fake()->paragraph().'</p>',
            'project_status' => ProjectStatus::Upcoming,
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'area' => fake()->city(),
            'land_area_value' => (float) fake()->numberBetween(1, 10000),
            'land_area_unit' => LandAreaUnit::Sqft,
            'building_count' => (int) fake()->numberBetween(1, 12),
            'floor_count' => (int) fake()->numberBetween(1, 40),
            'floor_label' => 'G+'.(string) fake()->numberBetween(1, 40),
            'basement_count' => (int) fake()->numberBetween(0, 2),
            'total_units' => (int) fake()->numberBetween(1, 120),
            'parking_info' => fake()->word(),
            'architect' => fake()->name(),
            'rajuk_approval_ref' => (string) fake()->unique()->numberBetween(1000, 9999),
            'is_featured' => false,
            'display_order' => (int) fake()->numberBetween(0, 100),
            'seo_title' => null,
            'seo_description' => null,
            'canonical_url' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * A land project: no building facts, only land facts.
     */
    public function land(): static
    {
        return $this->state(fn (): array => [
            'type' => ProjectType::Land,
            'building_count' => null,
            'floor_count' => null,
            'floor_label' => null,
            'basement_count' => null,
            'total_units' => null,
            'parking_spaces' => null,
        ]);
    }

    public function scheduled(?DateTimeInterface $publishedAt = null): static
    {
        return $this->state(fn (): array => [
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $publishedAt ?? now()->addDay(),
        ]);
    }
}
