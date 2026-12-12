<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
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
            'type_id' => InvestorDocumentType::factory(),
            // A fiscal-year start inside the form's accepted range, so a
            // factory row can always be saved again from the admin form.
            'fiscal_year_start' => fake()->numberBetween(2020, 2026),
            'document_date' => null,
            'meeting_no' => null,
            'meeting_date' => null,
            'notice_media_id' => null,
            'login_process_url' => null,
            'period_type' => null,
            'summary' => fake()->sentence(8),
            'media_id' => null,
            'is_gated' => false,
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        // A published document always carries a public file: the
        // readiness blocker refuses to publish without one, and the
        // public page never renders a file-less row. Tests that need a
        // published document without a file override media_id explicitly.
        return $this->state(fn (): array => [
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'media_id' => Media::factory()->document()->state([
                'visibility' => Media::VISIBILITY_PUBLIC,
            ]),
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
