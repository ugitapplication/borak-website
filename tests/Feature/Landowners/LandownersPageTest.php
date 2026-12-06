<?php

namespace Tests\Feature\Landowners;

use App\Http\Controllers\LandownerController;
use App\Models\Enquiry;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LandownersPageTest extends TestCase
{
    use RefreshDatabase;

    private function settings(array $overrides = []): SiteSetting
    {
        return SiteSetting::factory()->create(array_merge([
            'company_name' => 'Acme Estates',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
        ], $overrides));
    }

    private function validLandownerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Karim Uddin',
            'phone' => '+8801712345678',
            'email' => 'karim@example.test',
            'purpose' => 'landowner',
            'land_location' => 'Bashundhara R/A, Dhaka',
            'plot_size_katha' => '7.5',
            'message' => 'We own the plot jointly as a family and would like to understand the process.',
            'source_page' => '/landowners',
            'consent' => '1',
            'website' => '',
        ], $overrides);
    }

    public function test_landowners_page_renders_every_section(): void
    {
        $this->settings();

        $this->get(route('landowners.index'))
            ->assertOk()
            ->assertSee('For Landowners')
            ->assertSee('Your')
            ->assertSee('land,')
            // The headline is word-masked: each word sits in its own
            // span, so "trusted hands." is never contiguous HTML.
            ->assertSee('trusted')
            ->assertSee('hands.')
            ->assertSee('A partner, not a promise')
            ->assertSee('A record you can check')
            ->assertSee('Four steps, no surprises')
            ->assertSee('Free feasibility study')
            ->assertSee('Tell us about your land')
            ->assertSee('name="land_location"', false)
            ->assertSee('name="plot_size_katha"', false)
            ->assertSee('Before you say yes')
            ->assertSee('What is a land joint venture?')
            ->assertSee('What if the building is delayed')
            ->assertSee('images/landowners-hero.jpg', false);
    }

    public function test_landowners_page_shows_contact_details_from_settings(): void
    {
        $this->settings();

        $this->get(route('landowners.index'))
            ->assertOk()
            ->assertSee('+8801700000000')
            ->assertSee('info@acme.test')
            ->assertSee('12 Main Road, Dhaka');
    }

    public function test_landowners_page_uses_the_media_library_hero_when_present(): void
    {
        $media = Media::factory()->public()->create([
            'title' => LandownerController::HERO_MEDIA_TITLE,
            'alt_text' => 'A Borak land photograph',
        ]);

        $expectedUrl = app(MediaUrlResolver::class)->url($media, 'medium');

        $this->get(route('landowners.index'))
            ->assertOk()
            ->assertSee($expectedUrl, false)
            ->assertDontSee('images/landowners-hero.jpg', false);
    }

    public function test_landowner_enquiry_is_stored_in_the_inbox_with_its_plot(): void
    {
        Mail::fake();
        $this->settings();

        $this->post(route('enquiries.store'), $this->validLandownerPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertSame('Karim Uddin', $enquiry->name);
        $this->assertSame('landowner', $enquiry->purpose->value);
        $this->assertSame('/landowners', $enquiry->source_page);
        $this->assertStringContainsString('Land location: Bashundhara R/A, Dhaka', $enquiry->message);
        $this->assertStringContainsString('Plot size: 7.5 katha', $enquiry->message);
        $this->assertStringContainsString('We own the plot jointly', $enquiry->message);
    }

    public function test_landowner_enquiry_requires_the_land_details(): void
    {
        Mail::fake();

        $this->post(route('enquiries.store'), $this->validLandownerPayload(['land_location' => '', 'plot_size_katha' => '']))
            ->assertSessionHasErrors(['land_location', 'plot_size_katha']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_landowner_enquiry_rejects_bad_input(): void
    {
        Mail::fake();

        $this->post(route('enquiries.store'), $this->validLandownerPayload([
            'phone' => '',
            'email' => 'not-an-email',
            'plot_size_katha' => 'seven',
            'consent' => '0',
        ]))->assertSessionHasErrors(['phone', 'email', 'plot_size_katha', 'consent']);

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_general_enquiries_do_not_require_land_details(): void
    {
        Mail::fake();
        $this->settings();

        $this->post(route('enquiries.store'), [
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'email' => 'ayesha@example.test',
            'purpose' => 'enquire',
            'message' => 'I would like to know the price of an apartment.',
            'consent' => '1',
            'website' => '',
        ])
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $this->assertDatabaseCount('enquiries', 1);
    }
}
