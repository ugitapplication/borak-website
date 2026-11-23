<?php

namespace Tests\Feature\Enquiries;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Support\Enquiries\EnquiryNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnquirySubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'email' => 'ayesha@example.test',
            'purpose' => 'site_visit',
            'message' => 'I would like to visit the project this weekend.',
            'consent' => '1',
            'website' => '',
        ], $overrides);
    }

    public function test_valid_enquiry_is_stored_and_emailed_to_sales(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $project = Project::factory()->published()->create(['slug' => 'enquiry-tower']);

        $this->post(route('enquiries.store'), $this->validPayload(['project_id' => $project->getKey()]))
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Ayesha Rahman',
            'phone' => '+8801712345678',
            'project_id' => $project->getKey(),
            'purpose' => 'site_visit',
            'status' => 'new',
            'email_sent' => true,
        ]);

        Mail::assertQueued(EnquiryReceived::class, 1);
    }

    public function test_landowner_enquiry_is_stored_with_the_landowner_purpose(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $this->post(route('enquiries.store'), $this->validPayload(['purpose' => 'landowner']))
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Ayesha Rahman',
            'purpose' => 'landowner',
        ]);
    }

    public function test_contact_page_preselects_the_landowner_purpose(): void
    {
        $this->get('/contact?purpose=landowner')
            ->assertOk()
            ->assertSee('<option value="landowner" selected', false)
            ->assertSee('Landowner (joint venture)', false);
    }

    public function test_contact_page_falls_back_to_enquire_for_an_unknown_purpose(): void
    {
        $this->get('/contact?purpose=not_a_purpose')
            ->assertOk()
            ->assertSee('<option value="enquire" selected', false)
            ->assertDontSee('<option value="landowner" selected', false);
    }

    public function test_enquiry_without_a_project_is_stored_as_a_general_enquiry(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Ayesha Rahman',
            'project_id' => null,
        ]);
    }

    public function test_invalid_enquiry_is_rejected_and_nothing_is_stored(): void
    {
        Mail::fake();

        $this->post(route('enquiries.store'), $this->validPayload(['phone' => '', 'consent' => '0']))
            ->assertSessionHasErrors(['phone', 'consent']);

        $this->assertDatabaseCount('enquiries', 0);
        Mail::assertNothingQueued();
    }

    public function test_honeypot_submission_is_rejected_silently(): void
    {
        Mail::fake();

        $this->post(route('enquiries.store'), $this->validPayload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('enquiries', 0);
        Mail::assertNothingQueued();
    }

    public function test_enquiry_for_a_draft_project_is_rejected(): void
    {
        $draft = Project::factory()->create(['slug' => 'draft-tower']);

        $this->post(route('enquiries.store'), $this->validPayload(['project_id' => $draft->getKey()]))
            ->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_enquiry_is_stored_even_when_the_notification_email_fails(): void
    {
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        $this->app->bind(EnquiryNotifier::class, fn (): EnquiryNotifier => new class extends EnquiryNotifier
        {
            public function notify(Enquiry $enquiry): bool
            {
                return false;
            }
        });

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertFalse($enquiry->email_sent);
        $this->assertNotNull($enquiry->email_error);
    }

    public function test_more_than_five_submissions_per_minute_are_throttled(): void
    {
        Mail::fake();
        SiteSetting::factory()->create(['primary_email' => 'sales@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('enquiries.store'), $this->validPayload(['name' => 'Visitor '.$i]))->assertRedirect();
        }

        $this->post(route('enquiries.store'), $this->validPayload(['name' => 'Visitor 5']))
            ->assertStatus(429);

        $this->assertDatabaseCount('enquiries', 5);
    }
}
