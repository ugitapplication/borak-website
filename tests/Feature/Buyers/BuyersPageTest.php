<?php

namespace Tests\Feature\Buyers;

use App\Enums\EnquiryPurpose;
use App\Models\Enquiry;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectCategory;
use Database\Seeders\BuyersPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyers_page_renders_all_sections(): void
    {
        $response = $this->get(route('buyers.index'));

        $response->assertOk();
        // Word-masked headline: asserted word by word, like Landowners.
        $response->assertSee('Find');
        $response->assertSee('your');
        $response->assertSee('address.');
        $response->assertSee('Buy with your eyes open');
        // Static blade text is not escaped by Blade, so search raw.
        $response->assertSee('Residences & commercial spaces across Dhaka', false);
        $response->assertSee('Work out what it costs you');
        $response->assertSee('What is inside the walls');
        $response->assertSee('From first visit to your keys');
        $response->assertDontSee('Buying from Dubai, London or Toronto?');
        $response->assertSee('Good questions, straight answers');
        $response->assertSee('Walk the site before you sign');
    }

    public function test_explorer_lists_the_latest_six_published_projects(): void
    {
        $category = ProjectCategory::factory()->create(['name' => 'Residential', 'slug' => 'residential']);
        $projects = collect(range(0, 7))->map(fn (int $i) => Project::factory()->published()->create([
            'name' => "Tower {$i}",
            'category_id' => $category->getKey(),
            'published_at' => now()->subDays(7 - $i),
        ]));
        Project::factory()->create([
            'name' => 'Draft Tower',
            'category_id' => $category->getKey(),
            'publication_status' => 'draft',
        ]);

        $response = $this->get(route('buyers.index'));

        $response->assertOk();
        foreach ([2, 3, 4, 5, 6, 7] as $i) {
            $response->assertSee($projects[$i]->publicUrl());
        }
        // The two oldest published projects live on the projects list.
        $response->assertDontSee($projects[0]->publicUrl());
        $response->assertDontSee($projects[1]->publicUrl());
        $response->assertDontSee('Draft Tower');
        $response->assertSee('Price on request');
        // No filter chips: a shortlist needs no client-side filtering.
        $response->assertDontSee('data-buyers-filter', false);
        $response->assertSee('View all projects');
        $response->assertDontSee('published in the CMS');
    }

    public function test_explorer_renders_an_honest_empty_state_without_published_projects(): void
    {
        $response = $this->get(route('buyers.index'));

        $response->assertOk();
        $response->assertSee('No published projects yet.');
    }

    public function test_calculator_renders_with_inputs_and_the_honest_note(): void
    {
        $response = $this->get(route('buyers.index'));

        $response->assertOk();
        $response->assertSee('data-buyers-calculator', false);
        $response->assertSee('Price per sq ft', false);
        $response->assertSee('the figure the sales team quoted you', false);
        $response->assertSee('These figures come from the numbers you enter.', false);
        $response->assertSee('Nothing here is a Borak price or payment term', false);
    }

    public function test_visit_form_stores_a_real_enquiry_with_the_visit_folded_in(): void
    {
        $project = Project::factory()->published()->create(['name' => 'Visit Tower']);

        $response = $this->post(route('enquiries.store'), [
            'name' => 'Rahim Uddin',
            'phone' => '+8801712345678',
            'email' => 'rahim@example.test',
            'project_id' => $project->getKey(),
            'purpose' => 'site_visit',
            'visit_date' => '2026-12-10',
            'visit_slot' => '11:30',
            'guests' => 2,
            'message' => 'We are looking for a 3-bedroom apartment.',
            'consent' => '1',
            'source_page' => '/buyers',
            'website' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertSame(EnquiryPurpose::SiteVisit, $enquiry->purpose);
        $this->assertSame($project->getKey(), $enquiry->project_id);
        $this->assertStringContainsString('Site visit: 2026-12-10 at 11:30', $enquiry->message);
        $this->assertStringContainsString('Guests: 2', $enquiry->message);
        $this->assertStringContainsString('We are looking for a 3-bedroom apartment.', $enquiry->message);
    }

    public function test_visit_form_rejects_an_invalid_slot(): void
    {
        $response = $this->post(route('enquiries.store'), [
            'name' => 'Rahim Uddin',
            'phone' => '+8801712345678',
            'purpose' => 'site_visit',
            'visit_date' => '2026-12-10',
            'visit_slot' => '09:00',
            'message' => 'We are looking for a 3-bedroom apartment.',
            'consent' => '1',
            'website' => '',
        ]);

        $response->assertSessionHasErrors('visit_slot');
        $this->assertSame(0, Enquiry::query()->count());
    }

    public function test_site_visit_without_visit_fields_still_stores(): void
    {
        $response = $this->post(route('enquiries.store'), [
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'purpose' => 'site_visit',
            'message' => 'I would like to visit the project this weekend.',
            'consent' => '1',
            'website' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('enquiry_sent');
        $this->assertSame(1, Enquiry::query()->count());
    }

    public function test_buyers_page_claims_no_invented_numbers_or_timelines(): void
    {
        $content = (string) $this->get(route('buyers.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('72-hour', $content);
        $this->assertStringNotContainsString('10-day', $content);
        $this->assertStringNotContainsString('50:50', $content);
        $this->assertStringNotContainsString('36,500', $content);
        $this->assertStringNotContainsString('Do good', $content);
    }

    public function test_buyers_hero_seeder_creates_the_media_record_idempotently(): void
    {
        $this->seed(BuyersPageSeeder::class);
        $this->seed(BuyersPageSeeder::class);

        $this->assertSame(
            1,
            Media::query()->where('title', 'Buyers — Hero')->count(),
        );
    }
}
