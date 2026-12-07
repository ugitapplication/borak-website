<?php

namespace Tests\Feature\Pages;

use App\Enums\CareerContentType;
use App\Models\CareerContent;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CareersTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayesha Rahman',
            'email' => 'ayesha@example.test',
            'phone' => '+8801712345678',
            'current_role' => 'Site Engineer',
            'current_company' => 'Acme Builders',
            'experience_years' => '3.5',
            'expected_salary' => '65000',
            'notice_period' => '1 month',
            'profile_url' => 'https://www.linkedin.com/in/ayesha-rahman',
            'cover_note' => 'I would like to build homes with Borak.',
            'consent' => '1',
        ], $overrides);
    }

    private function validFilePayload(array $overrides = []): array
    {
        return array_merge($this->validPayload(), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    public function test_careers_listing_renders(): void
    {
        $this->get(route('careers.index'))
            ->assertOk()
            ->assertSee('Build your career with Borak')
            ->assertSee('Find your role')
            ->assertSee('How hiring works');
    }

    public function test_careers_listing_shows_honest_empty_state_when_no_roles(): void
    {
        $this->get(route('careers.index'))
            ->assertOk()
            ->assertSee('No open roles right now')
            ->assertSee('send a general application')
            ->assertSee('No open roles right now — send a general application');
    }

    public function test_careers_listing_shows_published_roles_and_hides_the_rest(): void
    {
        $open = Job::factory()->create(['title' => 'Senior Site Engineer']);
        Job::factory()->draft()->create(['title' => 'Draft Role Never Listed']);
        Job::factory()->closed()->create(['title' => 'Closed Role Never Listed']);
        Job::factory()->pastDeadline()->create(['title' => 'Past Deadline Role Never Listed']);

        $this->get(route('careers.index'))
            ->assertOk()
            ->assertSee('Senior Site Engineer')
            ->assertDontSee('Draft Role Never Listed')
            ->assertDontSee('Closed Role Never Listed')
            ->assertDontSee('Past Deadline Role Never Listed')
            ->assertSee('1 open role');
    }

    public function test_careers_listing_shows_salary_only_when_hr_entered_one(): void
    {
        Job::factory()->create([
            'title' => 'Role With Salary',
            'salary_min' => 50000,
            'salary_max' => 70000,
        ]);
        Job::factory()->withoutSalary()->create(['title' => 'Role Without Salary']);

        $response = $this->get(route('careers.index'))->assertOk();

        $response->assertSee('Role With Salary');
        $response->assertSee('50,000');
        $response->assertSee('70,000');
        $response->assertSee('Role Without Salary');
        $response->assertDontSee('Negotiable');
    }

    public function test_careers_filters_narrow_the_list(): void
    {
        Job::factory()->create(['title' => 'Sales Executive', 'department' => 'Sales']);
        Job::factory()->create(['title' => 'Design Engineer', 'department' => 'Engineering']);

        $this->get(route('careers.index', ['department' => 'Sales']))
            ->assertOk()
            ->assertSee('Sales Executive')
            ->assertDontSee('Design Engineer');

        $this->get(route('careers.index', ['q' => 'Design']))
            ->assertOk()
            ->assertSee('Design Engineer')
            ->assertDontSee('Sales Executive');
    }

    public function test_job_detail_renders_and_404s_on_bad_slug_or_draft(): void
    {
        $job = Job::factory()->create([
            'title' => 'Senior Site Engineer',
            'summary' => '<p>Run a site from foundation to handover.</p>',
            'responsibilities' => '<ol><li>Run the site day to day</li><li>Keep the work safe</li></ol>',
            'requirements' => '<ol><li>Five years on site</li><li>A civil engineering degree</li></ol>',
        ]);

        $this->get(route('careers.show', $job))
            ->assertOk()
            ->assertSee('Senior Site Engineer')
            ->assertSee('Run a site from foundation to handover.')
            ->assertSee('Run the site day to day')
            ->assertSee('Five years on site')
            ->assertSee('Apply for Senior Site Engineer')
            // The RichEditor HTML renders as a list, not escaped text.
            ->assertSee('<li>Run the site day to day</li>', false)
            ->assertSee('<li>Five years on site</li>', false);

        $this->get('/careers/no-such-role')->assertNotFound();

        $draft = Job::factory()->draft()->create(['title' => 'Draft Role']);
        $this->get(route('careers.show', $draft))->assertNotFound();
    }

    public function test_apply_validates_and_stores_cv_on_disk(): void
    {
        Storage::fake('local');

        $job = Job::factory()->create(['title' => 'Senior Site Engineer']);

        $response = $this->post(route('careers.apply', $job), $this->validFilePayload());

        $response->assertRedirect();
        $response->assertSessionHas('application_ref');

        $ref = session('application_ref');
        $this->assertMatchesRegularExpression('/^BRL-HR-[A-Z0-9]{6}$/', $ref);

        $this->assertDatabaseHas('job_applications', [
            'ref' => $ref,
            'job_id' => $job->id,
            'name' => 'Ayesha Rahman',
            'email' => 'ayesha@example.test',
            'status' => 'new',
        ]);

        $application = JobApplication::query()->where('ref', $ref)->firstOrFail();

        // The CV lives on disk as a path, never as bytes in the row.
        $this->assertIsString($application->cv_path);
        $this->assertStringStartsWith('job-applications/', $application->cv_path);
        $this->assertSame('cv.pdf', $application->cv_original_name);
        Storage::disk('local')->assertExists($application->cv_path);

        // The success page carries the reference and no email promise.
        $this->withSession(['application_ref' => $ref])
            ->get(route('careers.show', $job))
            ->assertOk()
            ->assertSee('Application received')
            ->assertSee($ref)
            ->assertSee('We will contact you');
    }

    public function test_apply_rejects_oversized_cv(): void
    {
        Storage::fake('local');

        $job = Job::factory()->create();

        $this->post(route('careers.apply', $job), $this->validFilePayload([
            'cv' => UploadedFile::fake()->create('cv.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_apply_rejects_wrong_file_type(): void
    {
        Storage::fake('local');

        $job = Job::factory()->create();

        $this->post(route('careers.apply', $job), $this->validFilePayload([
            'cv' => UploadedFile::fake()->create('cv.txt', 100, 'text/plain'),
        ]))->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_apply_requires_consent_and_a_valid_phone(): void
    {
        Storage::fake('local');

        $job = Job::factory()->create();

        $payload = $this->validFilePayload();
        unset($payload['consent']);

        $this->post(route('careers.apply', $job), $payload)
            ->assertSessionHasErrors('consent');

        $this->post(route('careers.apply', $job), $this->validFilePayload(['phone' => '123']))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_general_application_stores_without_a_job(): void
    {
        Storage::fake('local');

        $response = $this->post(route('careers.apply-general'), $this->validFilePayload());

        $response->assertRedirect();
        $response->assertSessionHas('application_ref');

        $this->assertDatabaseHas('job_applications', [
            'ref' => session('application_ref'),
            'job_id' => null,
            'name' => 'Ayesha Rahman',
            'status' => 'new',
        ]);

        $this->get(route('careers.general-application'))
            ->assertOk()
            ->assertSee('Tell us what you do');
    }

    public function test_no_invented_salary_benefit_or_timeline_text_renders(): void
    {
        $response = $this->get(route('careers.index'))->assertOk();

        // No salary claim, no retention period, no time promise.
        $response->assertDontSee('Negotiable');
        $response->assertDontSee('twelve months');
        $response->assertDontSee('12 months');
        $response->assertDontSee('week');

        // Sections with no admin copy stay hidden.
        $response->assertDontSee('What you get');
        $response->assertDontSee('Before you apply');

        // The hiring steps render, without a time promise in the copy.
        $response->assertSee('If it is a fit on both sides, we make you an offer in writing.');
    }

    public function test_admin_only_sections_render_when_hr_adds_copy(): void
    {
        CareerContent::factory()->create([
            'type' => CareerContentType::Principle,
            'title' => 'Build it like you live in it',
            'body' => 'Every home we hand over is one we would live in ourselves.',
        ]);
        CareerContent::factory()->benefit()->create([
            'title' => 'Festival bonus',
            'body' => 'Two festival bonuses a year.',
        ]);
        CareerContent::factory()->faq()->create([
            'title' => 'Do you hire fresh graduates?',
            'body' => 'Yes — some roles are open to fresh graduates.',
        ]);

        $this->get(route('careers.index'))
            ->assertOk()
            ->assertSee('Build it like you live in it')
            ->assertSee('Festival bonus')
            ->assertSee('Do you hire fresh graduates?');
    }

    public function test_cv_download_requires_sign_in_and_works_for_an_admin(): void
    {
        Storage::fake('local');

        $job = Job::factory()->create();
        $application = JobApplication::factory()->create(['job_id' => $job->id]);
        Storage::disk('local')->put($application->cv_path, 'fake cv content');

        $this->get(route('admin.job-applications.cv', $application))
            ->assertRedirect(route('filament.admin.auth.login'));

        $admin = $this->userWithRole('administrator');

        $response = $this->actingAs($admin)
            ->get(route('admin.job-applications.cv', $application));

        $response->assertOk();
        $this->assertStringContainsString(
            $application->cvDownloadName(),
            (string) $response->headers->get('content-disposition'),
        );
        $this->assertSame('fake cv content', $response->streamedContent());
    }
}
