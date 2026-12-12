<?php

namespace Database\Factories;

use App\Models\InvestorDocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InvestorDocumentType>
 */
class InvestorDocumentTypeFactory extends Factory
{
    protected $model = InvestorDocumentType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::headline($name),
            'slug' => Str::slug($name),
            'description' => null,
            'sort_order' => fake()->numberBetween(0, 90),
            'is_active' => true,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => null,
        ];
    }

    public function financials(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Audited financial statements',
            'slug' => 'financials',
            'description' => 'Financial statements audited by the external auditor.',
            'sort_order' => 10,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_FINANCIALS,
        ]);
    }

    public function annualReport(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Annual report',
            'slug' => 'annual-report',
            'description' => 'The full yearly report to shareholders.',
            'sort_order' => 20,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_ANNUAL_REPORTS,
        ]);
    }

    public function agm(): static
    {
        return $this->state(fn (): array => [
            'name' => 'AGM / EGM',
            'slug' => 'agm',
            'description' => 'Notices and outcomes of annual and extraordinary general meetings.',
            'sort_order' => 30,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_AGM,
        ]);
    }

    public function dividend(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Dividend',
            'slug' => 'dividend',
            'description' => 'Dividend declarations and payment notices.',
            'sort_order' => 40,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_DIVIDENDS,
        ]);
    }

    public function shareholding(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Shareholding pattern',
            'slug' => 'shareholding',
            'description' => 'Shareholding pattern disclosures.',
            'sort_order' => 50,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_SHAREHOLDING,
        ]);
    }

    public function ipo(): static
    {
        return $this->state(fn (): array => [
            'name' => 'IPO',
            'slug' => 'ipo',
            'description' => 'Initial public offering documents and notices.',
            'sort_order' => 60,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_IPO,
        ]);
    }

    public function disclosure(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Disclosure',
            'slug' => 'disclosure',
            'description' => 'Price-sensitive and other regulatory disclosures.',
            'sort_order' => 70,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_DISCLOSURES,
        ]);
    }

    public function priceSensitiveInformation(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Price Sensitive Information',
            'slug' => 'price-sensitive-information',
            'description' => 'Price-sensitive information notices published by BORAK.',
            'sort_order' => 65,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_PRICE_SENSITIVE,
        ]);
    }

    public function notice(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Notice',
            'slug' => 'notice',
            'description' => 'General notices to shareholders and investors.',
            'sort_order' => 100,
            'scope' => InvestorDocumentType::SCOPE_INVESTORS,
            'hub' => InvestorDocumentType::HUB_DISCLOSURES,
        ]);
    }

    public function policy(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Policy',
            'slug' => 'policy',
            'description' => 'Board-approved company policies.',
            'sort_order' => 80,
            'scope' => InvestorDocumentType::SCOPE_GOVERNANCE,
            'hub' => InvestorDocumentType::HUB_POLICIES,
        ]);
    }

    public function codeOfConduct(): static
    {
        return $this->state(fn (): array => [
            'name' => 'Code of Conduct',
            'slug' => 'code-of-conduct',
            'description' => 'Codes of conduct for the board and employees.',
            'sort_order' => 90,
            'scope' => InvestorDocumentType::SCOPE_GOVERNANCE,
            'hub' => InvestorDocumentType::HUB_CODE_OF_CONDUCT,
        ]);
    }
}
