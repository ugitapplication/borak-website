<?php

namespace Tests\Feature\Blocks;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryFormSectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $config
     */
    private function addBlock(Page $page, string $type, int $sortOrder, array $config): void
    {
        $page->blocks()->create([
            'block_type' => $type,
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => $config,
            'label' => $type,
            'is_enabled' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function enquiryConfig(): array
    {
        return [
            'eyebrow' => 'Contact',
            'heading' => "Let's connect",
            'description' => 'Share your details, and one of our team will be in touch shortly.',
            'background_media_id' => null,
            'submit_label' => 'Send enquiry',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ctaConfig(): array
    {
        return [
            'eyebrow' => 'Contact',
            'heading' => 'Speak with the company',
            'description' => 'For company and project enquiries, contact the BORAK team.',
            'button_label' => 'Contact us',
            'button_url' => '/contact',
        ];
    }

    public function test_the_section_renders_the_enquiry_form_over_navy(): void
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);
        $this->addBlock($page, 'enquiry_form', 0, $this->enquiryConfig());
        Project::factory()->published()->create(['name' => 'Borak Heights']);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSee('bg-era-navy-deep', false);
        // The form card is cream, like every other enquiry-form card on
        // the site — a white card here would split the pattern again.
        $response->assertSee('bg-era-cream', false);
        $response->assertSeeText("Let's connect");
        $response->assertSeeText('Share your details, and one of our team will be in touch shortly.');
        $response->assertSee('action="'.route('enquiries.store').'"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="phone"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="purpose"', false);
        $response->assertSee('name="project_id"', false);
        $response->assertSeeText('Borak Heights');
        $response->assertSeeText('Book a site visit');
        $response->assertSee('name="message"', false);
        $response->assertSee('name="consent"', false);
        // The honeypot rides along, hidden from real visitors.
        $response->assertSee('name="website"', false);
        $response->assertSeeText('Send enquiry');
    }

    public function test_the_homepage_contact_section_prefers_the_enquiry_form_over_the_cta(): void
    {
        $homepage = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
        $this->addBlock($homepage, 'cta', 0, $this->ctaConfig());
        $this->addBlock($homepage, 'enquiry_form', 1, $this->enquiryConfig());

        $response = $this->get('/')->assertOk();

        $response->assertSeeText("Let's connect");
        $response->assertSee('name="purpose"', false);
        // The CTA panel is suppressed when an enquiry form exists; its
        // D6 pill is the unique marker. The heading alone no longer
        // proves suppression: since Batch A the global book-a-call
        // modal carries the same "Speak with the company" heading.
        $response->assertDontSee('cta-era__btn', false);
    }

    public function test_a_homepage_with_only_a_cta_still_renders_its_contact_section(): void
    {
        $homepage = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
        $this->addBlock($homepage, 'cta', 0, $this->ctaConfig());

        $response = $this->get('/')->assertOk();

        $response->assertSeeText('Speak with the company');
    }

    public function test_the_section_form_submits_into_the_enquiry_inbox(): void
    {
        $project = Project::factory()->published()->create();

        $response = $this->post(route('enquiries.store'), [
            'name' => 'Ayesha Rahman',
            'phone' => '+880 1700 000000',
            'email' => 'ayesha@example.test',
            'project_id' => $project->id,
            'purpose' => 'site_visit',
            'message' => 'I would like to visit the project this Friday.',
            'source_page' => '/',
            'consent' => '1',
            'website' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('enquiry_sent', true);
        $this->assertDatabaseHas('enquiries', [
            'name' => 'Ayesha Rahman',
            'project_id' => $project->id,
            'purpose' => 'site_visit',
        ]);
    }
}
