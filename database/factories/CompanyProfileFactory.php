<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\CompanyProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyProfile>
 */
class CompanyProfileFactory extends Factory
{
    protected $model = CompanyProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'eyebrow' => 'Company',
            'heading' => 'A long-term builder of places in Bangladesh',
            'intro' => 'BORAK develops residential and commercial property with a focus on enduring quality.',
            'about' => '<p>BORAK is a real estate development company in Bangladesh.</p>',
            'history_intro' => null,
            'milestones' => [],
            'mission' => null,
            'vision' => null,
            'values' => [],
            'founded_on' => null,
            'commercial_operations_year' => null,
            'public_company_since' => null,
            'head_office' => null,
            'registered_address' => null,
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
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
