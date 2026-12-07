<?php

namespace Tests\Feature\Navigation;

use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationOverviewTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();

        Page::factory()->published()->create(['slug' => 'about-us']);

        $investors = NavigationItem::factory()->create([
            'label' => 'Investors',
            'page_id' => null,
            'url' => '/investors',
            'sort_order' => 10,
        ]);
        $financialInformation = NavigationItem::factory()->childOf($investors)->create([
            'label' => 'Financial Information',
            'page_id' => null,
            'url' => '/investors',
            'sort_order' => 10,
        ]);
        NavigationItem::factory()->childOf($financialInformation)->create([
            'label' => 'Financial Results',
            'page_id' => null,
            'url' => '/investors/financials',
            'sort_order' => 10,
        ]);
    }

    public function test_overlay_renders_without_overview(): void
    {
        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('id="site-menu-overlay"', $header);
        $this->assertStringNotContainsString('Overview', $header);
    }

    public function test_group_labels_are_links_to_their_hub_pages(): void
    {
        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringNotContainsString('<span class="menu-overlay__subgroup-label">', $header);
        $this->assertStringContainsString('class="menu-overlay__subgroup-label no-underline"', $header);
        $this->assertStringContainsString('Financial Information', $header);
        $this->assertStringContainsString('Financial Results', $header);
    }
}
