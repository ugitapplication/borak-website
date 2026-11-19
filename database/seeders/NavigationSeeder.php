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
 * `/about-us`, `/company-profile` and `/land-owners` with the consolidated
 * company structure. Sustainability is intentionally absent until a verified
 * page exists.
 */
class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        NavigationItem::query()
            ->whereNull('page_id')
            ->whereIn('url', ['/about-us', '/company-profile', '/land-owners'])
            ->delete();

        $legacyPageIds = Page::query()
            ->whereIn('slug', ['about-us', 'company-profile', 'land-owners'])
            ->pluck('id');

        NavigationItem::query()
            ->whereIn('page_id', $legacyPageIds)
            ->delete();

        $company = $this->item('Company', '/company', NavigationItem::LOCATION_HEADER, 10);
        $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_HEADER, 10, $company);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_HEADER, 20);
        $this->item('Contact', '/contact', NavigationItem::LOCATION_HEADER, 30);

        $footerCompany = $this->item('Company', '/company', NavigationItem::LOCATION_FOOTER, 10);
        $this->item('Company profile', '/company', NavigationItem::LOCATION_FOOTER, 10, $footerCompany);
        $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_FOOTER, 20, $footerCompany);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_FOOTER, 20);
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
