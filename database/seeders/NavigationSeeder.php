<?php

namespace Database\Seeders;

use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds the primary and footer menus.
 *
 * Menus are database-backed: this seeder is the initial deployment state, not
 * a second source of truth. It only ever adds rows that are missing. It
 * never updates an existing row, so an admin disable, reorder, or rename
 * survives a re-run, and it never deletes a row, so an admin-added row is
 * never removed. One-time cleanups do not belong here: if a seeded label
 * ever needs correcting, that is a data-fix migration or an admin edit.
 * Sustainability and company sub-pages are intentionally absent until
 * their pages are published: a URL menu item would render even while its
 * page is a draft, which would be a dead link. Legal pages are seeded,
 * but linked to their CMS pages rather than by URL: a page-linked item
 * only renders once its page is published, so the footer never shows a
 * dead link while the pages are still drafts. Investors and Governance
 * are seeded because their routes render honest empty states even before
 * any document or committee is published.
 */
class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        // About Us groups its children the way the mega menu renders
        // them: a child with children becomes a titled column. "Who We
        // Are" links to the About page's own sections (every anchor is
        // a real section id on that page); "Leadership" links to the
        // leadership page's sections. Two UHRL items are deliberately
        // NOT seeded: "Strategic Objectives" has no section on the
        // About page yet, and "Operations Team" is a hotel concept —
        // if Borak has such a team, create it as a Leadership Group in
        // admin and the menu item follows from there.
        // About Us links to the About page itself (not just its URL) so
        // the mega menu can read the page's description for the overview
        // rail. The page is seeded by AboutPageSeeder; on a fresh install
        // NavigationSeeder runs after it (see DatabaseSeeder), and on an
        // existing database the lookup below finds the page.
        $aboutPageId = Page::query()->where('slug', 'about-us')->value('id');
        $company = $this->item('About Us', '/about-us', NavigationItem::LOCATION_HEADER, 10, null, $aboutPageId, 'about-us');
        $whoWeAre = $this->item('Who We Are', '/about-us', NavigationItem::LOCATION_HEADER, 10, $company);
        $this->item('Company Profile', '/about-us', NavigationItem::LOCATION_HEADER, 10, $whoWeAre);
        $this->item('Vision & Mission', '/about-us#vision-mission', NavigationItem::LOCATION_HEADER, 20, $whoWeAre);
        $this->item('Core Values', '/about-us#core-values', NavigationItem::LOCATION_HEADER, 30, $whoWeAre);
        $this->item('Company Charter', '/about-us#company-charter', NavigationItem::LOCATION_HEADER, 40, $whoWeAre);
        $this->item('Message from the Chairperson', '/about-us#message-chairperson', NavigationItem::LOCATION_HEADER, 50, $whoWeAre);
        $this->item('Message from the Managing Director', '/about-us#message-md', NavigationItem::LOCATION_HEADER, 60, $whoWeAre);
        $leadership = $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_HEADER, 20, $company);
        $this->item('Board of Directors', '/company/leadership#board-of-directors', NavigationItem::LOCATION_HEADER, 10, $leadership);
        $this->item('Management Team', '/company/leadership#executive-leadership', NavigationItem::LOCATION_HEADER, 20, $leadership);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_HEADER, 20, null, null, 'projects');
        $this->item('Buyers', '/buyers', NavigationItem::LOCATION_HEADER, 21);
        $this->item('Landowners', '/landowners', NavigationItem::LOCATION_HEADER, 22);
        // Investors and Governance group their children the same way About
        // does: a child with children becomes a titled column in the mega
        // menu. The groups only regroup the existing routes — no new pages
        // or content. A group title links to its section hub (/investors,
        // /governance); the leaf links are unchanged.
        $investors = $this->item('Investors', '/investors', NavigationItem::LOCATION_HEADER, 25, null, null, 'investors');
        $financialInformation = $this->item('Financial Information', '/investors', NavigationItem::LOCATION_HEADER, 10, $investors);
        $this->item('Financial Results', '/investors/financials', NavigationItem::LOCATION_HEADER, 10, $financialInformation);
        $this->item('Annual Reports', '/investors/annual-reports', NavigationItem::LOCATION_HEADER, 20, $financialInformation);
        $this->item('Disclosures', '/investors/disclosures', NavigationItem::LOCATION_HEADER, 30, $financialInformation);
        $this->item('Price Sensitive Information', '/investors/price-sensitive', NavigationItem::LOCATION_HEADER, 40, $financialInformation);
        $dividend = $this->item('Dividend', '/investors', NavigationItem::LOCATION_HEADER, 20, $investors);
        $this->item('Dividends', '/investors/dividends', NavigationItem::LOCATION_HEADER, 10, $dividend);
        $investorsInformation = $this->item('Investors Information', '/investors', NavigationItem::LOCATION_HEADER, 30, $investors);
        $this->item('Annual General Meetings', '/investors/agm', NavigationItem::LOCATION_HEADER, 10, $investorsInformation);
        $this->item('Shareholding', '/investors/shareholding', NavigationItem::LOCATION_HEADER, 20, $investorsInformation);
        $ipo = $this->item('IPO', '/investors', NavigationItem::LOCATION_HEADER, 40, $investors);
        $this->item('IPO', '/investors/ipo', NavigationItem::LOCATION_HEADER, 10, $ipo);
        $investorsRelation = $this->item('Investors Relation', '/investors', NavigationItem::LOCATION_HEADER, 50, $investors);
        $this->item('Contact', '/investors/contact', NavigationItem::LOCATION_HEADER, 10, $investorsRelation);
        $governance = $this->item('Governance', '/governance', NavigationItem::LOCATION_HEADER, 26, null, null, 'governance');
        $boardCommittees = $this->item('Board Committees', '/governance', NavigationItem::LOCATION_HEADER, 10, $governance);
        $this->item('Committees', '/governance/committees', NavigationItem::LOCATION_HEADER, 10, $boardCommittees);
        $codeOfConduct = $this->item('Code of Conduct', '/governance', NavigationItem::LOCATION_HEADER, 20, $governance);
        $this->item('Code of Conduct', '/governance/code-of-conduct', NavigationItem::LOCATION_HEADER, 5, $codeOfConduct);
        $this->item('Policies', '/governance/policies', NavigationItem::LOCATION_HEADER, 10, $codeOfConduct);
        $corporateGovernance = $this->item('Corporate Governance', '/governance', NavigationItem::LOCATION_HEADER, 30, $governance);
        $this->item('Compliance', '/governance/compliance', NavigationItem::LOCATION_HEADER, 10, $corporateGovernance);
        $this->item('Careers', '/careers', NavigationItem::LOCATION_HEADER, 27);
        $this->item('Contact', '/contact', NavigationItem::LOCATION_HEADER, 30);

        $footerCompany = $this->item('Company', '/about-us', NavigationItem::LOCATION_FOOTER, 10, null, null, 'company');
        $this->item('Company profile', '/about-us', NavigationItem::LOCATION_FOOTER, 10, $footerCompany);
        $this->item('Leadership', '/company/leadership', NavigationItem::LOCATION_FOOTER, 20, $footerCompany);
        $this->item('Careers', '/careers', NavigationItem::LOCATION_FOOTER, 30, $footerCompany);
        $this->item('Contact', '/contact', NavigationItem::LOCATION_FOOTER, 40, $footerCompany);
        $this->item('Projects', '/projects', NavigationItem::LOCATION_FOOTER, 20, null, null, 'footer-projects');
        $footerInvestors = $this->item('Investors', '/investors', NavigationItem::LOCATION_FOOTER, 30, null, null, 'footer-investors');
        $this->item('Investor relations', '/investors', NavigationItem::LOCATION_FOOTER, 10, $footerInvestors);
        $this->item('Financial Results', '/investors/financials', NavigationItem::LOCATION_FOOTER, 20, $footerInvestors);
        $this->item('Annual Reports', '/investors/annual-reports', NavigationItem::LOCATION_FOOTER, 30, $footerInvestors);
        $this->item('Shareholding', '/investors/shareholding', NavigationItem::LOCATION_FOOTER, 40, $footerInvestors);
        $this->item('Dividends', '/investors/dividends', NavigationItem::LOCATION_FOOTER, 50, $footerInvestors);
        $this->item('Annual General Meetings', '/investors/agm', NavigationItem::LOCATION_FOOTER, 60, $footerInvestors);
        $this->item('IPO', '/investors/ipo', NavigationItem::LOCATION_FOOTER, 70, $footerInvestors);
        $this->item('Disclosures', '/investors/disclosures', NavigationItem::LOCATION_FOOTER, 80, $footerInvestors);
        $this->item('Price Sensitive Information', '/investors/price-sensitive', NavigationItem::LOCATION_FOOTER, 90, $footerInvestors);
        $footerGovernance = $this->item('Governance', '/governance', NavigationItem::LOCATION_FOOTER, 40, null, null, 'footer-governance');
        $this->item('Committees', '/governance/committees', NavigationItem::LOCATION_FOOTER, 10, $footerGovernance);
        $this->item('Policies', '/governance/policies', NavigationItem::LOCATION_FOOTER, 20, $footerGovernance);
        $this->item('Compliance', '/governance/compliance', NavigationItem::LOCATION_FOOTER, 30, $footerGovernance);
        $this->item('Code of Conduct', '/governance/code-of-conduct', NavigationItem::LOCATION_FOOTER, 40, $footerGovernance);

        // Legal pages are linked to their CMS pages, not custom URLs: a
        // page-linked item only renders once its page is published, so
        // the footer never shows a dead link while the pages are still
        // drafts. The Legal root links to the Privacy page — it only
        // ever renders as a group heading, never as a link, because it
        // always has a published child whenever it renders.
        $legalPages = Page::query()
            ->whereIn('slug', ['privacy', 'terms', 'cookies', 'accessibility'])
            ->pluck('id', 'slug');

        if ($legalPages->has('privacy')) {
            $footerLegal = $this->item('Legal', '/privacy', NavigationItem::LOCATION_FOOTER, 50, null, $legalPages['privacy'], 'legal');

            foreach ([
                'Privacy' => ['privacy', 10],
                'Terms' => ['terms', 20],
                'Cookies' => ['cookies', 30],
                'Accessibility' => ['accessibility', 40],
            ] as $label => [$slug, $sortOrder]) {
                if ($legalPages->has($slug)) {
                    $this->item($label, '/'.$slug, NavigationItem::LOCATION_FOOTER, $sortOrder, $footerLegal, $legalPages[$slug]);
                }
            }
        }

        // Regulatory & Government band: external authorities a visitor
        // can check Borak against, seeded as ordinary footer items so an
        // editor can reorder, rename, deactivate, or remove one without
        // code. URLs verified live on 2026-12-10. The root only provides
        // the band heading and grouping — it never renders as a link, so
        // its URL points at the investors hub the band sits under.
        $footerRegulatory = $this->item('Regulatory & Government', '/investors', NavigationItem::LOCATION_FOOTER, 60, null, null, 'regulatory');
        $this->item('RJSC — Registrar of Joint Stock Companies & Firms', 'https://ebrs.rjsc.gov.bd/public/home', NavigationItem::LOCATION_FOOTER, 10, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('BSEC — Bangladesh Securities and Exchange Commission', 'https://www.sec.gov.bd/', NavigationItem::LOCATION_FOOTER, 20, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('DSE — Dhaka Stock Exchange', 'https://new.dsebd.org', NavigationItem::LOCATION_FOOTER, 30, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('CSE — Chittagong Stock Exchange', 'https://www.cse.com.bd/', NavigationItem::LOCATION_FOOTER, 40, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('CDBL — Central Depository Bangladesh', 'https://www.cdbl.com.bd/', NavigationItem::LOCATION_FOOTER, 50, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('RAJUK — Rajdhani Unnayan Kartripakkha', 'https://www.rajuk.gov.bd/', NavigationItem::LOCATION_FOOTER, 60, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
        $this->item('REHAB — Real Estate & Housing Association of Bangladesh', 'https://www.rehab-bd.org/', NavigationItem::LOCATION_FOOTER, 70, $footerRegulatory, null, null, NavigationItem::TARGET_BLANK);
    }

    /**
     * Create a menu item only when it is missing, and never touch it
     * again afterwards. Keyed rows are matched by their system key;
     * unkeyed rows are matched by label, location, and parent. The
     * create array holds the full row and there is no update array at
     * all, so a re-run can only add a missing row.
     *
     * A soft-deleted match is restored instead of duplicated: a plain
     * lookup cannot see trashed rows, but the unique key still blocks
     * an insert, so without this a re-run after an admin delete would
     * fail. Nothing else about the row is changed on restore.
     */
    private function item(
        string $label,
        string $url,
        string $location,
        int $sortOrder,
        ?NavigationItem $parent = null,
        ?int $pageId = null,
        ?string $key = null,
        ?string $target = null,
    ): NavigationItem {
        $values = [
            'label' => $label,
            'location' => $location,
            'parent_id' => $parent?->getKey(),
            // The model allows a CMS page OR a custom URL, never both:
            // a page-linked item resolves its URL from the page.
            'page_id' => $pageId,
            'url' => $pageId !== null ? null : $url,
            'sort_order' => $sortOrder,
            'is_active' => true,
            'target' => $target ?? NavigationItem::TARGET_SELF,
        ];

        if ($key !== null) {
            $values['key'] = $key;
            $match = ['key' => $key];
        } else {
            $match = [
                'label' => $label,
                'location' => $location,
                'parent_id' => $parent?->getKey(),
            ];
        }

        $existing = NavigationItem::query()->withTrashed()->where($match)->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            return $existing;
        }

        return NavigationItem::query()->create($values);
    }
}
