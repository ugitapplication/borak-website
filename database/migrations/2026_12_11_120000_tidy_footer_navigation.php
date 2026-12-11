<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time footer navigation tidy for the approved footer rebuild.
 *
 * NavigationSeeder only ever adds missing rows — it never deletes or
 * reorders — so the two corrections below cannot ride the seeder:
 *
 * 1. Remove the duplicate footer Investors "Contact" link
 *    (/investors/contact). The footer Company column links to the real
 *    /contact page, and the governance audit (2026-12-01) already
 *    flagged /investors/contact as unnecessary. The row is soft-deleted,
 *    so an admin can restore it from the trash if it is ever wanted.
 * 2. Put the existing footer Company, Investors and Governance children
 *    in the approved demo order. Fresh installs get this order from the
 *    seeder; databases seeded earlier keep their old sort values until
 *    this runs. Only rows matched by parent system key plus URL are
 *    touched, so admin-added links keep their order.
 *
 * Ids are plucked before any update or delete (never a same-table
 * subquery inside an UPDATE or DELETE), and every step is a no-op when
 * its rows are already gone, so the migration is safe to re-run after
 * a half-applied failure on either SQLite or MySQL.
 */
return new class extends Migration
{
    /**
     * Approved child order per footer group root, keyed by child URL.
     *
     * @var array<string, array<string, int>>
     */
    private array $childOrder = [
        'company' => [
            '/about-us' => 10,
            '/company/leadership' => 20,
            '/careers' => 30,
            '/contact' => 40,
        ],
        'footer-investors' => [
            '/investors' => 10,
            '/investors/financials' => 20,
            '/investors/annual-reports' => 30,
            '/investors/shareholding' => 40,
            '/investors/dividends' => 50,
            '/investors/agm' => 60,
            '/investors/ipo' => 70,
            '/investors/disclosures' => 80,
        ],
        'footer-governance' => [
            '/governance/committees' => 10,
            '/governance/policies' => 20,
            '/governance/compliance' => 30,
            '/governance/code-of-conduct' => 40,
        ],
    ];

    public function up(): void
    {
        $rootIds = DB::table('navigation_items')
            ->where('location', 'footer')
            ->whereIn('key', array_keys($this->childOrder))
            ->pluck('id', 'key');

        if ($rootIds->isEmpty()) {
            return;
        }

        $investorsRootId = $rootIds->get('footer-investors');

        if ($investorsRootId !== null) {
            $duplicateIds = DB::table('navigation_items')
                ->where('location', 'footer')
                ->where('parent_id', $investorsRootId)
                ->where('url', '/investors/contact')
                ->whereNull('deleted_at')
                ->pluck('id');

            if ($duplicateIds->isNotEmpty()) {
                DB::table('navigation_items')
                    ->whereIn('id', $duplicateIds)
                    ->update(['deleted_at' => now()]);
            }
        }

        foreach ($this->childOrder as $key => $orderByUrl) {
            $rootId = $rootIds->get($key);

            if ($rootId === null) {
                continue;
            }

            $children = DB::table('navigation_items')
                ->where('location', 'footer')
                ->where('parent_id', $rootId)
                ->whereIn('url', array_keys($orderByUrl))
                ->whereNull('deleted_at')
                ->get(['id', 'url']);

            foreach ($children as $child) {
                DB::table('navigation_items')
                    ->where('id', $child->id)
                    ->update(['sort_order' => $orderByUrl[$child->url]]);
            }
        }
    }

    /**
     * One-time data tidy: there is nothing structural to reverse. The
     * removed duplicate stays in the trash for an admin to restore, and
     * link order is admin-editable from the navigation tree.
     */
    public function down(): void
    {
        //
    }
};
