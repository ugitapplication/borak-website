<?php

namespace Tests\Feature\Blocks;

use App\Models\Page;
use App\Models\PageBlock;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CtaSectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeCtaPage(): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'cta',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Contact',
                'heading' => 'Speak with the company',
                'description' => 'For company and project enquiries, contact the BORAK team.',
                'button_label' => 'Contact us',
                'button_url' => '/contact',
            ],
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    public function test_the_cta_renders_as_a_navy_panel_with_an_eyebrow_and_a_d6_pill_button(): void
    {
        SiteSetting::factory()->empty()->create();
        $page = $this->makeCtaPage();

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSee('bg-era-navy-deep', false);
        $response->assertSee('cta-era__btn', false);
        $response->assertSeeText('Contact');
        $response->assertSeeText('Speak with the company');
        $response->assertSeeText('For company and project enquiries, contact the BORAK team.');
        // No verified contact details exist, so no direct channels and
        // no address row are invented for the panel.
        $response->assertDontSee('Or reach us directly');
        $response->assertDontSee('Head office');
    }

    public function test_filled_site_settings_surface_direct_channels_and_the_address(): void
    {
        SiteSetting::factory()->create([
            'primary_phone' => '+880 1700 000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
        ]);
        $page = $this->makeCtaPage();

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Or reach us directly');
        $response->assertSee('href="tel:+8801700000000"', false);
        $response->assertSee('href="mailto:info@acme.test"', false);
        $response->assertSeeText('Head office');
        $response->assertSeeText('12 Main Road, Dhaka');
    }
}
