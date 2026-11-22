<?php

namespace Database\Factories;

use App\Enums\InvestorDocumentCategory;
use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestorDocument>
 */
class InvestorDocumentFactory extends Factory
{
    protected $model = InvestorDocument::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'category' => InvestorDocumentCategory::Financials,
            'period_label' => 'FY '.fake()->year(),
            'year' => (int) fake()->year(),
            'summary' => fake()->sentence(8),
            'media_id' => null,
            'is_gated' => false,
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

    public function gated(): static
    {
        return $this->state(fn (): array => ['is_gated' => true]);
    }
}
