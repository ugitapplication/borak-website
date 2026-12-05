<?php

namespace Tests\Feature\Pages;

use App\Models\Enquiry;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ContactEraTest extends TestCase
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

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'email' => 'ayesha@example.test',
            'purpose' => 'enquire',
            'message' => 'I would like to know more about your projects.',
            'consent' => '1',
            'website' => '',
            'source_page' => '/contact',
        ], $overrides);
    }

    public function test_contact_page_renders_every_era_section(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Talk to us')
            ->assertSee('contact-era__hero-title', false)
            ->assertSee('contact-era__intent-num', false)
            ->assertSee('data-purpose-card="enquire"', false)
            ->assertSee('data-purpose-card="site_visit"', false)
            ->assertSee('data-purpose-card="landowner"', false)
            ->assertSee('Tell us what you are looking for')
            ->assertSee('Send an enquiry')
            ->assertSee('data-book-call-open', false)
            ->assertSee('Visit us')
            ->assertSee('Head Office')
            ->assertSee('Before you ask')
            ->assertSee('+8801700000000')
            ->assertSee('info@acme.test')
            ->assertSee('12 Main Road, Dhaka');
    }

    public function test_contact_form_submits_a_real_enquiry(): void
    {
        Mail::fake();
        $this->settings(['primary_email' => 'sales@example.test']);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'purpose' => 'enquire',
            'source_page' => '/contact',
            'status' => 'new',
        ]);

        $this->assertSame(1, Enquiry::query()->count());
    }

    public function test_invalid_contact_form_is_rejected_and_nothing_is_stored(): void
    {
        Mail::fake();
        $this->settings();

        $this->post(route('enquiries.store'), $this->validPayload(['name' => '', 'phone' => '']))
            ->assertSessionHasErrors(['name', 'phone']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_landowner_purpose_is_preselected_from_the_query_string(): void
    {
        $this->settings();

        $this->get('/contact?purpose=landowner')
            ->assertOk()
            ->assertSee('value="landowner" selected', false);
    }

    public function test_site_visit_purpose_is_preselected_from_the_query_string(): void
    {
        $this->settings();

        $this->get('/contact?purpose=site_visit')
            ->assertOk()
            ->assertSee('value="site_visit" selected', false);
    }
}
