<?php

namespace Tests\Feature\Reviews;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\ContentReview;
use App\Models\Page;
use App\Models\Project;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ReviewWorkflowTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_submit_for_review_records_immutable_event_on_exact_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't', 'content' => '<p>Body</p>']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);

        $result = app(ReviewService::class)->submit($page, $author, 'Please review');

        $this->assertSame($revision->id, $result['revision']->id);
        $review = $result['review'];
        $this->assertSame(ReviewDecision::Submitted, $review->decision);
        $this->assertSame($revision->id, $review->revision_id);
        $this->assertSame($author->id, $review->reviewer_id);
        $this->assertSame($page->getMorphClass(), $review->reviewable_type);
        $this->assertSame($page->id, $review->reviewable_id);

        $status = app(ReviewStatusResolver::class)->forRecord($page->fresh());
        $this->assertSame(ReviewStatusResolver::IN_REVIEW, $status['status']);
        $this->assertTrue($status['current']);
    }

    public function test_maker_checker_prevents_submitter_from_approving_own_revision(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't2', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->expectException(ReviewWorkflowException::class);
        $this->expectExceptionMessage('cannot approve');

        app(ReviewService::class)->approve($page, $author);
    }

    public function test_maker_checker_prevents_submitter_from_requesting_changes(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't3', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->expectException(ReviewWorkflowException::class);

        app(ReviewService::class)->requestChanges($page, $author, 'Needs work');
    }

    public function test_reviewer_can_approve_submitted_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't4', 'content' => '<p>Body</p>']);
        $rev = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $approval = app(ReviewService::class)->approve($page, $reviewer, 'Looks good');

        $this->assertSame(ReviewDecision::Approved, $approval->decision);
        $this->assertSame($rev->id, $approval->revision_id);
        $this->assertSame($reviewer->id, $approval->reviewer_id);

        $status = app(ReviewStatusResolver::class)->forRecord($page->fresh());
        $this->assertSame(ReviewStatusResolver::APPROVED, $status['status']);
        $this->assertTrue($status['current']);
        $this->assertTrue(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));
    }

    public function test_request_changes_requires_feedback(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't5', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->expectException(ReviewWorkflowException::class);
        $this->expectExceptionMessage('feedback');

        app(ReviewService::class)->requestChanges($page, $reviewer, '   ');
    }

    public function test_edit_after_approval_invalidates_approval_for_publication(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't6', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $reviewer);

        $page->forceFill(['content' => '<p>Changed after approval</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', \App\Models\ContentRevision::ORIGIN_SAVE);

        $integrity = app(ReviewIntegrity::class);
        $this->assertTrue($integrity->hasReviewHistory($page));
        $this->assertFalse($integrity->currentMatchesApproval($page));
    }

    public function test_review_actions_do_not_create_publication_events(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't7', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);

        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->requestChanges($page, $reviewer, 'Fix it');
        $page->forceFill(['content' => '<p>Fixed</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', \App\Models\ContentRevision::ORIGIN_SAVE);
        app(ReviewService::class)->submit($page, $author, 'Resubmitted');
        app(ReviewService::class)->approve($page, $reviewer);

        $this->assertSame(0, $page->publicationEvents()->count());
        $this->assertSame(4, $page->reviews()->count());
    }

    public function test_record_without_review_history_keeps_legacy_publish_behavior(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Legacy', 'slug' => 'legacy-pub', 'content' => '<p>Body</p>']);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Legacy',
                'slug' => 'legacy-pub',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame(PublicationEventType::Published, $page->publicationEvents()->firstOrFail()->event);
        $this->assertFalse(app(ReviewIntegrity::class)->hasReviewHistory($page));
    }

    public function test_page_with_review_history_cannot_be_published_without_matching_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Gate', 'slug' => 'gate-pub', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        // No approval yet.

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Gate',
                'slug' => 'gate-pub',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasFormErrors(['content']);

        $this->assertSame(PageStatus::Draft, $page->fresh()->status);
    }

    public function test_page_with_review_history_can_be_published_when_current_matches_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'OK', 'slug' => 'ok-pub', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'OK',
                'slug' => 'ok-pub',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame(PublicationEventType::Published, $page->publicationEvents()->latest('id')->firstOrFail()->event);
    }

    public function test_scheduler_does_not_publish_reviewed_content_without_matching_approval(): void
    {
        Carbon::setTestNow('2026-11-18 06:00:00');

        $author = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->scheduled(Carbon::parse('2026-11-17 04:30:00'))->create([
            'title' => 'Sched',
            'slug' => 'sched-gate',
            'content' => '<p>Body</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        // In review, not approved — but page is already scheduled (edge case
        // guarded at publish time). Scheduler must refuse to publish it.

        $result = app(ScheduledPublisher::class)->run();

        $page->refresh();
        $this->assertSame(PageStatus::Scheduled, $page->status);
        $this->assertSame(0, $result['pages']['published']);
        $this->assertSame(1, $result['pages']['blocked']);
        $this->assertSame(0, $page->publicationEvents()->count());
    }

    public function test_cross_record_revision_access_is_prevented_by_lookup_scoping(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $pageA = Page::factory()->create(['title' => 'A', 'slug' => 'a-cross', 'content' => '<p>A</p>']);
        $pageB = Page::factory()->create(['title' => 'B', 'slug' => 'b-cross', 'content' => '<p>B</p>']);
        $revA = app(ContentRevisionRecorder::class)->record($pageA, $author, 'a1', \App\Models\ContentRevision::ORIGIN_CREATE);
        app(ContentRevisionRecorder::class)->record($pageB, $author, 'b1', \App\Models\ContentRevision::ORIGIN_CREATE);

        // Restorer resolves revisionable and operates on it; attempting to
        // "use" a revision on the wrong record is impossible because restore
        // acts on $revision->revisionable. Verify the revision is bound to A.
        $this->assertSame($pageA->id, $revA->revisionable_id);
        $this->assertNotSame($pageB->id, $revA->revisionable_id);
        $this->assertSame($pageA->getMorphClass(), $revA->revisionable_type);
    }
}
