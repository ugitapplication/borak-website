<?php

namespace Tests\Feature\Pages;

use App\Enums\OfficeType;
use App\Models\Office;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function settings(array $overrides = []): SiteSetting
    {
        return SiteSetting::factory()->create(array_merge([
            'company_name' => 'Acme Estates',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
        ], $overrides));
    }

    public function test_the_page_routes_intent_and_carries_every_channel(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Talk to us')
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('aria-label="Call us"', false)
            ->assertSee('data-purpose-card="enquire"', false)
            ->assertSee('data-purpose-card="site_visit"', false)
            ->assertSee('data-purpose-card="landowner"', false)
            ->assertSee('+8801700000000')
            ->assertSee('info@acme.test')
            ->assertSee('12 Main Road, Dhaka')
            ->assertSee('Send an enquiry')
            ->assertDontSee('wa.me');
    }

    public function test_whatsapp_appears_once_a_number_is_configured(): void
    {
        $this->settings(['whatsapp_number' => '+880 1712-345678']);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('https://wa.me/8801712345678', false)
            ->assertSee('WhatsApp');
    }

    public function test_the_page_emits_local_business_and_faq_schema(): void
    {
        $settings = $this->settings();

        Office::factory()->create([
            'site_setting_id' => $settings->getKey(),
            'name' => 'Head Office',
            'type' => OfficeType::Registered->value,
            'address' => '12 Main Road, Dhaka',
            'business_hours' => 'Sun-Thu, 9:00-18:00',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
            'is_primary' => true,
        ]);

        // The schema type names appear nowhere in the page copy, so
        // their presence proves the JSON-LD blocks rendered — asserted
        // as plain words because the exact JSON escaping of the quotes
        // depends on the PHP build's json_encode flags.
        $this->get('/contact')
            ->assertOk()
            ->assertSee('ContactPage')
            ->assertSee('RealEstateAgent')
            ->assertSee('FAQPage')
            ->assertSee('How do I book a site visit?')
            ->assertSee('When is the head office open?')
            ->assertSee('Sun-Thu, 9:00-18:00')
            ->assertSee('google.com/maps?q=23.8103,90.4125', false);
    }

    public function test_the_map_finds_the_head_office_by_address_when_no_office_is_recorded(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Visit us')
            ->assertSee('Head Office')
            ->assertSee('google.com/maps?q=12+Main+Road', false)
            ->assertSee('destination=12+Main+Road', false);
    }

    public function test_the_hours_question_waits_for_verified_hours(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('How do I book a site visit?')
            ->assertDontSee('When is the head office open?');
    }
}
