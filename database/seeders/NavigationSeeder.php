<?php

namespace Database\Seeders;

use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds the primary and footer menus.
 *
 * Menus are database-backed: this seeder is the initial deployment state, not
 * a second source of truth. It replaces the legacy page links that pointed at
 * `/company-profile` and `/land-owners`, and the retired `/company` address,
 * with the About page at `/about-us`. Sustainability, company sub-pages and legal pages are
 * intentionally absent until their pages are published: a URL menu item
 * would render even while its page is a draft, which would be a dead link.
 * Investors and Governance are seeded because their routes render honest
 * empty states even before any document or committee is published.
 */
class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        NavigationItem::query()
            ->whereNull('page_id')
            ->whereIn('url', ['/company-profile', '/land-owners'])
            ->delete();

        $legacyPageIds = Page::query()
            ->whereIn('slug', ['company-profile', 'land-owners'])
            ->pluck('id');

        NavigationItem::query()
            ->whereIn('page_id', $legacyPageIds)
            ->delete();

        // `/company` retired into the About page: drop every item that
        // still points at it (and their children) before the About Us
        // items below are (re)created.
        $retiredCompanyIds = NavigationItem::query()
            ->whereNull('page_id')
            ->where('url', '/company')
            ->pluck('id');

        NavigationItem::query()->whereIn('parent_id', $retiredCompanyIds)->delete();
        NavigationItem::query()->whereIn('id', $retiredCompanyIds)->delete();

        $company = $this->item('About Us', '/about-us', NavigationItem::LOCATION_HEADER, 10);
        $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_HEADER, 10, $company);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_HEADER, 20);
        $investors = $this->item('Investors', '/investors', NavigationItem::LOCATION_HEADER, 25);
        $this->item('Financial Results', '/investors/financials', NavigationItem::LOCATION_HEADER, 10, $investors);
        $this->item('Annual Reports', '/investors/annual-reports', NavigationItem::LOCATION_HEADER, 20, $investors);
        $this->item('Annual General Meetings', '/investors/agm', NavigationItem::LOCATION_HEADER, 30, $investors);
        $this->item('Dividends', '/investors/dividends', NavigationItem::LOCATION_HEADER, 40, $investors);
        $this->item('Shareholding', '/investors/shareholding', NavigationItem::LOCATION_HEADER, 50, $investors);
        $this->item('IPO', '/investors/ipo', NavigationItem::LOCATION_HEADER, 60, $investors);
        $this->item('Disclosures', '/investors/disclosures', NavigationItem::LOCATION_HEADER, 70, $investors);
        $this->item('Contact', '/investors/contact', NavigationItem::LOCATION_HEADER, 80, $investors);
        $governance = $this->item('Governance', '/governance', NavigationItem::LOCATION_HEADER, 26);
        $this->item('Committees', '/governance/committees', NavigationItem::LOCATION_HEADER, 10, $governance);
        $this->item('Policies', '/governance/policies', NavigationItem::LOCATION_HEADER, 20, $governance);
        $this->item('Compliance', '/governance/compliance', NavigationItem::LOCATION_HEADER, 30, $governance);
        $this->item('Contact', '/contact', NavigationItem::LOCATION_HEADER, 30);

        $footerCompany = $this->item('Company', '/about-us', NavigationItem::LOCATION_FOOTER, 10);
        $this->item('Company profile', '/about-us', NavigationItem::LOCATION_FOOTER, 10, $footerCompany);
        $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_FOOTER, 20, $footerCompany);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_FOOTER, 20);
        $footerInvestors = $this->item('Investors', '/investors', NavigationItem::LOCATION_FOOTER, 30);
        $this->item('Financial Results', '/investors/financials', NavigationItem::LOCATION_FOOTER, 10, $footerInvestors);
        $this->item('Annual Reports', '/investors/annual-reports', NavigationItem::LOCATION_FOOTER, 20, $footerInvestors);
        $this->item('Annual General Meetings', '/investors/agm', NavigationItem::LOCATION_FOOTER, 30, $footerInvestors);
        $this->item('Dividends', '/investors/dividends', NavigationItem::LOCATION_FOOTER, 40, $footerInvestors);
        $this->item('Shareholding', '/investors/shareholding', NavigationItem::LOCATION_FOOTER, 50, $footerInvestors);
        $this->item('IPO', '/investors/ipo', NavigationItem::LOCATION_FOOTER, 60, $footerInvestors);
        $this->item('Disclosures', '/investors/disclosures', NavigationItem::LOCATION_FOOTER, 70, $footerInvestors);
        $this->item('Contact', '/investors/contact', NavigationItem::LOCATION_FOOTER, 80, $footerInvestors);
        $footerGovernance = $this->item('Governance', '/governance', NavigationItem::LOCATION_FOOTER, 40);
        $this->item('Committees', '/governance/committees', NavigationItem::LOCATION_FOOTER, 10, $footerGovernance);
        $this->item('Policies', '/governance/policies', NavigationItem::LOCATION_FOOTER, 20, $footerGovernance);
        $this->item('Compliance', '/governance/compliance', NavigationItem::LOCATION_FOOTER, 30, $footerGovernance);
    }

    private function item(
        string $label,
        string $url,
        string $location,
        int $sortOrder,
        ?NavigationItem $parent = null,
    ): NavigationItem {
        return NavigationItem::query()->updateOrCreate(
            [
                'label' => $label,
                'location' => $location,
                'parent_id' => $parent?->getKey(),
            ],
            [
                'page_id' => null,
                'url' => $url,
                'sort_order' => $sortOrder,
                'is_active' => true,
                'target' => NavigationItem::TARGET_SELF,
            ],
        );
    }
}
