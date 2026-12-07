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

class LandownersEraTest extends TestCase
{
    use RefreshDatabase;

    private function settings(): SiteSetting
    {
        return SiteSetting::factory()->create([
            'company_name' => 'Acme Estates',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
        ]);
    }

    public function test_landowners_page_renders_in_the_era_language_in_order(): void
    {
        $this->settings();

        $this->get(route('landowners.index'))
            ->assertOk()
            // The whole page lives in the ERA scope.
            ->assertSee('class="landowners-era"', false)
            // Hero: Gloock word-masked headline + header theme.
            ->assertSee('landowners-era__hero-title', false)
            ->assertSee('data-header-theme="dark"', false)
            // Sections in order, with their ERA titles.
            ->assertSeeInOrder([
                'A partner, not a promise',
                'Four steps, no surprises',
                'Tell us about your land',
                'Before you say yes',
            ])
            ->assertSee('landowners-era__section-title', false)
            // Numbered trust rows and steps.
            ->assertSee('landowners-era__num', false)
            ->assertSee('landowners-era__step-num', false)
            // Cream form card + FAQ indicator classes.
            ->assertSee('landowners-era__form-card', false)
            ->assertSee('landowners-era__faq-item', false)
            ->assertSee('landowners-era__faq-question', false)
            // Copy is unchanged by the restyle.
            ->assertSee('Free feasibility study')
            ->assertSee('since 1991');
    }

    public function test_landowners_page_uses_the_bundled_hero_by_default(): void
    {
        $this->settings();

        $this->get(route('landowners.index'))
            ->assertOk()
            ->assertSee('images/landowners-hero.jpg', false);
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

    public function test_landowner_enquiry_is_stored_with_its_plot(): void
    {
        Mail::fake();
        $this->settings();

        $this->post(route('enquiries.store'), [
            'name' => 'Karim Uddin',
            'phone' => '+8801712345678',
            'email' => 'karim@example.test',
            'purpose' => 'landowner',
            'land_location' => 'Bashundhara R/A, Dhaka',
            'plot_size_katha' => '7.5',
            'message' => 'We own the plot jointly as a family.',
            'source_page' => '/landowners',
            'consent' => '1',
            'website' => '',
        ])
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertSame('landowner', $enquiry->purpose->value);
        $this->assertSame('/landowners', $enquiry->source_page);
        $this->assertStringContainsString('Land location: Bashundhara R/A, Dhaka', $enquiry->message);
        $this->assertStringContainsString('Plot size: 7.5 katha', $enquiry->message);
    }

    public function test_landowner_enquiry_requires_the_land_details(): void
    {
        Mail::fake();

        $this->post(route('enquiries.store'), [
            'name' => 'Karim Uddin',
            'phone' => '+8801712345678',
            'email' => 'karim@example.test',
            'purpose' => 'landowner',
            'land_location' => '',
            'plot_size_katha' => '',
            'message' => 'We own the plot jointly as a family.',
            'source_page' => '/landowners',
            'consent' => '1',
            'website' => '',
        ])->assertSessionHasErrors(['land_location', 'plot_size_katha']);

        $this->assertDatabaseCount('enquiries', 0);
    }
}
