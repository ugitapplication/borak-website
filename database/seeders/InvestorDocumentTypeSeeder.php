<?php

namespace Database\Seeders;

use App\Models\InvestorDocumentType;
use Illuminate\Database\Seeder;

class InvestorDocumentTypeSeeder extends Seeder
{
    /**
     * @return array<string, array{name: string, description: string, sort_order: int, scope: string, hub: string}>
     */
    private function types(): array
    {
        return [
            'financials' => ['name' => 'Audited financial statements', 'description' => 'Financial statements audited by the external auditor.', 'sort_order' => 10, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_FINANCIALS],
            'annual-report' => ['name' => 'Annual report', 'description' => 'The full yearly report to shareholders.', 'sort_order' => 20, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_ANNUAL_REPORTS],
            'agm' => ['name' => 'AGM / EGM', 'description' => 'Notices and outcomes of annual and extraordinary general meetings.', 'sort_order' => 30, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_AGM],
            'dividend' => ['name' => 'Dividend', 'description' => 'Dividend declarations and payment notices.', 'sort_order' => 40, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_DIVIDENDS],
            'shareholding' => ['name' => 'Shareholding pattern', 'description' => 'Shareholding pattern disclosures.', 'sort_order' => 50, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_SHAREHOLDING],
            'ipo' => ['name' => 'IPO', 'description' => 'Initial public offering documents and notices.', 'sort_order' => 60, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_IPO],
            'price-sensitive-information' => ['name' => 'Price Sensitive Information', 'description' => 'Price-sensitive information notices published by BORAK.', 'sort_order' => 65, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_PRICE_SENSITIVE],
            'disclosure' => ['name' => 'Disclosure', 'description' => 'Price-sensitive and other regulatory disclosures.', 'sort_order' => 70, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_DISCLOSURES],
            'policy' => ['name' => 'Policy', 'description' => 'Board-approved company policies.', 'sort_order' => 80, 'scope' => InvestorDocumentType::SCOPE_GOVERNANCE, 'hub' => InvestorDocumentType::HUB_POLICIES],
            'compliance' => ['name' => 'Compliance', 'description' => 'Compliance certificates and corporate governance compliance documents.', 'sort_order' => 85, 'scope' => InvestorDocumentType::SCOPE_GOVERNANCE, 'hub' => InvestorDocumentType::HUB_POLICIES],
            'code-of-conduct' => ['name' => 'Code of Conduct', 'description' => 'Codes of conduct for the board and employees.', 'sort_order' => 90, 'scope' => InvestorDocumentType::SCOPE_GOVERNANCE, 'hub' => InvestorDocumentType::HUB_CODE_OF_CONDUCT],
            'notice' => ['name' => 'Notice', 'description' => 'General notices to shareholders and investors.', 'sort_order' => 100, 'scope' => InvestorDocumentType::SCOPE_INVESTORS, 'hub' => InvestorDocumentType::HUB_DISCLOSURES],
        ];
    }

    /**
     * Re-running never clobbers admin-managed edits made in the panel —
     * only the slug is used to find the row, and only brand-new rows
     * take the seeded values.
     */
    public function run(): void
    {
        foreach ($this->types() as $slug => $details) {
            InvestorDocumentType::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $details['name'],
                    'slug' => $slug,
                    'description' => $details['description'],
                    'sort_order' => $details['sort_order'],
                    'is_active' => true,
                    'scope' => $details['scope'],
                    'hub' => $details['hub'],
                ],
            );
        }
    }
}
