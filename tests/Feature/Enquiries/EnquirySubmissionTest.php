<?php

namespace Tests\Feature\Enquiries;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Mail;
use Mockery;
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
        ]);

        $this->assertNotNull(Enquiry::query()->firstOrFail()->email_sent_at);

        Mail::assertSent(EnquiryReceived::class, 1);
        Mail::assertSent(EnquiryReceived::class, 'sales@example.test');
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

        $pendingMail = Mockery::mock(PendingMail::class);
        $pendingMail->shouldReceive('send')->once()->andThrow(new \Exception('SMTP connection failed.'));

        $mailer = Mockery::mock(Mailer::class);
        $mailer->shouldReceive('to')->once()->with('sales@example.test')->andReturn($pendingMail);

        Mail::swap($mailer);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertNull($enquiry->email_sent_at);
        $this->assertSame('SMTP connection failed.', $enquiry->email_error);
    }

    public function test_enquiry_is_emailed_to_the_dedicated_enquiry_address_when_set(): void
    {
        Mail::fake();
        SiteSetting::factory()->create([
            'primary_email' => 'info@example.test',
            'enquiry_email' => 'enquiries@example.test',
        ]);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        Mail::assertSent(EnquiryReceived::class, 1);
        Mail::assertSent(EnquiryReceived::class, 'enquiries@example.test');
        Mail::assertNotSent(EnquiryReceived::class, 'info@example.test');
    }

    public function test_enquiry_falls_back_to_primary_email_when_no_enquiry_address_is_set(): void
    {
        Mail::fake();
        SiteSetting::factory()->create([
            'primary_email' => 'sales@example.test',
            'enquiry_email' => null,
        ]);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        Mail::assertSent(EnquiryReceived::class, 1);
        Mail::assertSent(EnquiryReceived::class, 'sales@example.test');
    }

    public function test_enquiry_is_stored_with_an_error_when_no_enquiry_email_is_configured(): void
    {
        Mail::fake();

        $this->assertDatabaseCount('site_settings', 0);

        $this->post(route('enquiries.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('enquiry_sent');

        $enquiry = Enquiry::query()->firstOrFail();

        $this->assertSame('Ayesha Rahman', $enquiry->name);
        $this->assertNull($enquiry->email_sent_at);
        $this->assertSame('No enquiry email is configured in Site Settings.', $enquiry->email_error);
        Mail::assertNothingSent();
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
