<?php

namespace Database\Factories;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Models\GovernanceContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GovernanceContent>
 */
class GovernanceContentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => null,
            'topics' => [],
            'framework_text' => null,
            'document_id' => null,
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function forPage(GovernanceContentPage $page): static
    {
        return $this->state(fn (array $attributes): array => [
            'page' => $page,
        ]);
    }
}
