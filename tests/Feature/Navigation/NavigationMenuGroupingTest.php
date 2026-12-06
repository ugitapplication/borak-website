<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use Database\Seeders\NavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationMenuGroupingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
        $this->seed(NavigationSeeder::class);
    }

    public function test_investors_menu_is_grouped_into_five_groups(): void
    {
        $investors = $this->headerRoot('Investors');

        $this->assertSame(
            ['Financial Information', 'Dividend', 'Investors Information', 'IPO', 'Investors Relation'],
            $investors->children()->pluck('label')->all(),
        );

        $this->assertSame(
            ['Financial Results', 'Annual Reports', 'Disclosures'],
            $this->childLabels($investors, 'Financial Information'),
        );
        $this->assertSame(['Dividends'], $this->childLabels($investors, 'Dividend'));
        $this->assertSame(
            ['Annual General Meetings', 'Shareholding'],
            $this->childLabels($investors, 'Investors Information'),
        );
        $this->assertSame(['IPO'], $this->childLabels($investors, 'IPO'));
        $this->assertSame(['Contact'], $this->childLabels($investors, 'Investors Relation'));
    }

    public function test_governance_menu_is_grouped_into_three_groups(): void
    {
        $governance = $this->headerRoot('Governance');

        $this->assertSame(
            ['Board Committees', 'Code of Conduct', 'Corporate Governance'],
            $governance->children()->pluck('label')->all(),
        );

        $this->assertSame(['Committees'], $this->childLabels($governance, 'Board Committees'));
        $this->assertSame(['Code of Conduct', 'Policies'], $this->childLabels($governance, 'Code of Conduct'));
        $this->assertSame(['Compliance'], $this->childLabels($governance, 'Corporate Governance'));
    }

    public function test_reseeding_keeps_the_grouping_without_duplicates_or_orphans(): void
    {
        $before = NavigationItem::query()->count();

        $this->seed(NavigationSeeder::class);

        $this->assertSame($before, NavigationItem::query()->count());
        $this->assertSame(
            ['Financial Information', 'Dividend', 'Investors Information', 'IPO', 'Investors Relation'],
            $this->headerRoot('Investors')->children()->pluck('label')->all(),
        );
        $this->assertSame(
            ['Board Committees', 'Code of Conduct', 'Corporate Governance'],
            $this->headerRoot('Governance')->children()->pluck('label')->all(),
        );

        // Every child still points at a row that exists: the flat-row
        // cleanup must never orphan a leaf into a top-level item.
        $this->assertSame(0, NavigationItem::query()->whereNotNull('parent_id')->whereDoesntHave('parent')->count());
    }

    private function headerRoot(string $label): NavigationItem
    {
        return NavigationItem::query()
            ->where('location', NavigationItem::LOCATION_HEADER)
            ->where('label', $label)
            ->whereNull('parent_id')
            ->firstOrFail();
    }

    /** @return array<int, string> */
    private function childLabels(NavigationItem $parent, string $groupLabel): array
    {
        $group = $parent->children()->where('label', $groupLabel)->firstOrFail();

        return $group->children()->pluck('label')->all();
    }
}
