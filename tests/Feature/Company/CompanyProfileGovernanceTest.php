<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Enums\ReviewDecision;
use App\Filament\Pages\ManageCompanyProfile;
use App\Models\CompanyProfile;
use App\Models\ContentRevision;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\CompanyProfileBaseline;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CompanyProfileGovernanceTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    public function test_initial_publication_is_blocked_without_approval(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Unapproved heading',
            'intro' => 'Unapproved introduction.',
        ]);
        app(ContentRevisionRecorder::class)->record($profile, $manager, 'v1', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($manager);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Unapproved heading',
                'intro' => 'Unapproved introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $profile->refresh();
        $this->assertSame(PublicationStatus::Draft, $profile->publication_status);
        $this->assertSame(0, $profile->publicationEvents()->count());
        $this->assertFalse(app(ReviewIntegrity::class)->publicationAllowed($profile));
    }

    public function test_new_profile_cannot_be_created_as_published_without_approval(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'First publication heading',
                'intro' => 'First publication introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $this->assertDatabaseCount('company_profiles', 0);
        $this->assertDatabaseCount('content_revisions', 0);
        $this->assertDatabaseCount('publication_events', 0);
    }

    public function test_submitter_cannot_approve_their_own_revision(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create();
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);

        app(ReviewService::class)->submit($profile, $author);

        $this->expectException(ReviewWorkflowException::class);
        $this->expectExceptionMessage('cannot approve');

        app(ReviewService::class)->approve($profile, $author);
    }

    public function test_submitter_cannot_approve_their_own_resubmission(): void
    {
        $revisionAuthor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $submitter = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create();
        app(ContentRevisionRecorder::class)->record($profile, $revisionAuthor, 'v1', ContentRevision::ORIGIN_CREATE);

        app(ReviewService::class)->submit($profile, $submitter);

        $this->expectException(ReviewWorkflowException::class);
        $this->expectExceptionMessage('submission you made yourself');

        app(ReviewService::class)->approve($profile, $submitter);
    }

    public function test_different_authorized_reviewer_can_approve_and_then_publish(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Approved heading',
            'intro' => 'Approved introduction.',
        ]);
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);

        app(ReviewService::class)->submit($profile, $author);
        $approval = app(ReviewService::class)->approve($profile, $reviewer, 'Verified.');

        $this->assertSame(ReviewDecision::Approved, $approval->decision);
        $this->assertTrue(app(ReviewIntegrity::class)->publicationAllowed($profile->fresh()));

        $this->actingAs($reviewer);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Approved heading',
                'intro' => 'Approved introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame(1, $profile->revisions()->count());
        $this->assertSame(
            PublicationEventType::Published,
            $profile->publicationEvents()->latest('id')->firstOrFail()->event,
        );
    }

    public function test_approval_is_bound_to_the_exact_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Approved heading',
            'intro' => 'Approved introduction.',
        ]);
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($profile, $author);
        app(ReviewService::class)->approve($profile, $reviewer);

        $profile->forceFill(['heading' => 'Changed after approval'])->save();
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        $this->assertFalse(app(ReviewIntegrity::class)->publicationAllowed($profile->fresh()));

        $this->actingAs($reviewer);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Changed after approval',
                'intro' => 'Approved introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $this->assertSame(PublicationStatus::Draft, $profile->fresh()->publication_status);
    }

    public function test_request_changes_blocks_publication_until_a_new_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create();
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($profile, $author);

        app(ReviewService::class)->requestChanges($profile, $reviewer, 'Please verify the dates.');

        $status = app(ReviewStatusResolver::class)->forRecord($profile->fresh());
        $this->assertSame(ReviewStatusResolver::CHANGES_REQUESTED, $status['status']);
        $this->assertFalse(app(ReviewIntegrity::class)->publicationAllowed($profile->fresh()));
    }

    public function test_direct_publish_call_is_blocked_without_review_history(): void
    {
        $profile = CompanyProfile::factory()->draft()->create();

        $this->assertFalse(app(ReviewIntegrity::class)->hasReviewHistory($profile));
        $this->assertFalse(app(ReviewIntegrity::class)->publicationAllowed($profile));

        $this->expectException(ValidationException::class);

        app(ReviewIntegrity::class)->assertPublishable($profile, 'data.publication_status');
    }

    public function test_review_permissions_are_separate_from_update_and_publish(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create();

        $this->assertTrue(Gate::forUser($editor)->allows('submitReview', $profile));
        $this->assertFalse(Gate::forUser($editor)->allows('approveReview', $profile));
        $this->assertFalse(Gate::forUser($editor)->allows('requestChanges', $profile));

        $this->assertTrue(Gate::forUser($manager)->allows('submitReview', $profile));
        $this->assertTrue(Gate::forUser($manager)->allows('approveReview', $profile));
        $this->assertTrue(Gate::forUser($manager)->allows('requestChanges', $profile));
    }

    public function test_existing_published_profile_stays_public_and_gets_a_baseline_revision(): void
    {
        $profile = CompanyProfile::factory()->published()->create([
            'heading' => 'Existing live heading',
        ]);
        $publishedAt = $profile->published_at;

        $baseline = app(CompanyProfileBaseline::class)->ensure($profile);

        $this->assertNotNull($baseline);
        $this->assertSame(1, $baseline->revision_number);
        $this->assertNull($baseline->author_id);
        $this->assertSame(0, $profile->reviews()->count());

        $profile->refresh();
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertTrue($profile->published_at->equalTo($publishedAt));

        // The profile record stays published; its old public address now
        // redirects to the About page, where the company story lives.
        $this->get('/company')->assertRedirect('/about-us');
    }

    public function test_unapproved_save_cannot_change_existing_live_content(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->published()->create([
            'heading' => 'Original live heading',
            'intro' => 'Original live introduction.',
        ]);
        app(CompanyProfileBaseline::class)->ensure($profile);

        $this->actingAs($manager);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Silently changed heading',
                'intro' => 'Original live introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['publication_status']);

        $profile->refresh();
        $this->assertSame('Original live heading', $profile->heading);
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame(1, $profile->revisions()->count());

        // The stored record is the live content now: the old public
        // address redirects to the About page instead of rendering it.
        $this->get('/company')->assertRedirect('/about-us');
    }

    public function test_new_revision_after_a_live_edit_requires_fresh_approval(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->published()->create([
            'heading' => 'Original live heading',
            'intro' => 'Original live introduction.',
        ]);
        app(CompanyProfileBaseline::class)->ensure($profile);

        $this->actingAs($author);
        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Updated live heading',
                'intro' => 'Updated live introduction.',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();
        $this->assertSame(PublicationStatus::Draft, $profile->publication_status);
        $this->assertSame(2, $profile->revisions()->count());
        $this->assertFalse(app(ReviewIntegrity::class)->publicationAllowed($profile));

        app(ReviewService::class)->submit($profile, $author);
        app(ReviewService::class)->approve($profile, $reviewer);

        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Updated live heading',
                'intro' => 'Updated live introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame('Updated live heading', $profile->heading);

        $this->get('/company')->assertRedirect('/about-us');
    }

    public function test_history_page_renders_revisions_for_the_singleton_profile(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'History heading',
        ]);
        app(ContentRevisionRecorder::class)->record($profile, $manager, 'Baseline', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($manager)
            ->get('/admin/company-profile/history')
            ->assertOk()
            ->assertSee('Company profile revision history')
            ->assertSee('History heading')
            ->assertSee('Not submitted for review')
            ->assertSee('Submit for review');
    }

    public function test_restoring_exact_approved_content_into_published_profile_succeeds(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Approved live heading',
            'intro' => 'Approved live introduction.',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $approvedRevision = $recorder->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($profile, $author);
        app(ReviewService::class)->approve($profile, $reviewer);

        $this->actingAs($reviewer);
        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Approved live heading',
                'intro' => 'Approved live introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->forceFill(['heading' => 'Changed while live'])->save();
        $recorder->record($profile, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        app(ContentRevisionRestorer::class)->restore($approvedRevision, $author);

        $profile->refresh();
        $this->assertSame('Approved live heading', $profile->heading);
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);

        $latest = $profile->revisions()->latest('revision_number')->firstOrFail();
        $this->assertSame(ContentRevision::ORIGIN_RESTORE, $latest->origin);
        $this->assertTrue(app(ReviewIntegrity::class)->publicationAllowed($profile));
    }

    public function test_restoring_unapproved_content_into_published_profile_is_rolled_back(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->draft()->create([
            'heading' => 'Unapproved heading',
            'intro' => 'Unapproved introduction.',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $unapprovedRevision = $recorder->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);

        $profile->forceFill(['heading' => 'Approved heading'])->save();
        $recorder->record($profile, $author, 'v2', ContentRevision::ORIGIN_SAVE);
        app(ReviewService::class)->submit($profile, $author);
        app(ReviewService::class)->approve($profile, $reviewer);

        $this->actingAs($reviewer);
        Livewire::test(ManageCompanyProfile::class)
            ->fillForm([
                'heading' => 'Approved heading',
                'intro' => 'Unapproved introduction.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile->refresh();
        $beforeRevisions = $profile->revisions()->count();

        try {
            app(ContentRevisionRestorer::class)->restore($unapprovedRevision, $author);
            $this->fail('Restoring unapproved content into a published profile should be rejected.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $profile->refresh();
        $this->assertSame('Approved heading', $profile->heading);
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame($beforeRevisions, $profile->revisions()->count());
    }

    public function test_scheduler_blocks_an_unapproved_company_profile(): void
    {
        $profile = CompanyProfile::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);
        app(CompanyProfileBaseline::class)->ensure($profile);

        $result = app(ScheduledPublisher::class)->run();

        $profile->refresh();
        $this->assertSame(PublicationStatus::Scheduled, $profile->publication_status);
        $this->assertSame(0, $result['company_profiles']['published']);
        $this->assertSame(1, $result['company_profiles']['blocked']);
        $this->assertSame(0, $profile->publicationEvents()->count());
        $this->assertSame(ReviewStatusResolver::DRAFT, app(ReviewStatusResolver::class)->forRecord($profile)['status']);
    }

    public function test_scheduler_publishes_a_profile_with_a_matching_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $profile = CompanyProfile::factory()->create([
            'heading' => 'Scheduled heading',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);
        app(ContentRevisionRecorder::class)->record($profile, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($profile, $author);
        app(ReviewService::class)->approve($profile, $reviewer);

        $result = app(ScheduledPublisher::class)->run();

        $profile->refresh();
        $this->assertSame(PublicationStatus::Published, $profile->publication_status);
        $this->assertSame(1, $result['company_profiles']['published']);
        $this->assertSame(
            PublicationEventType::AutoPublished,
            $profile->publicationEvents()->latest('id')->firstOrFail()->event,
        );
    }
}
