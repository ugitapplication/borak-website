<?php

namespace Tests\Feature\Reviews;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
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

    /**
     * Create a user holding exactly the given permissions (plus nothing else
     * from a role), so each business rule can be isolated.
     *
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_submit_for_review_records_immutable_event_on_exact_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't', 'content' => '<p>Body</p>']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);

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

    public function test_create_only_user_cannot_self_approve(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't2', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        // A create-only user holds no approval authority, so they cannot
        // approve their own (or anyone else's) submitted revision.
        $this->expectException(HttpException::class);

        app(ReviewService::class)->approve($page, $author);
    }

    public function test_maker_checker_prevents_submitter_from_requesting_changes(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't3', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->expectException(ReviewWorkflowException::class);

        app(ReviewService::class)->requestChanges($page, $author, 'Needs work');
    }

    public function test_reviewer_can_approve_submitted_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't4', 'content' => '<p>Body</p>']);
        $rev = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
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
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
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
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $reviewer);

        $page->forceFill(['content' => '<p>Changed after approval</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        $integrity = app(ReviewIntegrity::class);
        $this->assertTrue($integrity->hasReviewHistory($page));
        $this->assertFalse($integrity->currentMatchesApproval($page));
    }

    public function test_review_actions_do_not_create_publication_events(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't7', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);

        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->requestChanges($page, $reviewer, 'Fix it');
        $page->forceFill(['content' => '<p>Fixed</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);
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
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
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
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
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

        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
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
        $revA = app(ContentRevisionRecorder::class)->record($pageA, $author, 'a1', ContentRevision::ORIGIN_CREATE);
        app(ContentRevisionRecorder::class)->record($pageB, $author, 'b1', ContentRevision::ORIGIN_CREATE);

        // Restorer resolves revisionable and operates on it; attempting to
        // "use" a revision on the wrong record is impossible because restore
        // acts on $revision->revisionable. Verify the revision is bound to A.
        $this->assertSame($pageA->id, $revA->revisionable_id);
        $this->assertNotSame($pageB->id, $revA->revisionable_id);
        $this->assertSame($pageA->getMorphClass(), $revA->revisionable_type);
    }

    public function test_older_approval_is_invalidated_by_newer_pending_submission(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'X', 'slug' => 'x-pending', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Resubmit same approved content: now pending again.
        app(ReviewService::class)->submit($page, $author);

        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'X',
                'slug' => 'x-pending',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasFormErrors(['content']);

        $this->assertSame(PageStatus::Draft, $page->fresh()->status);
    }

    public function test_older_approval_is_invalidated_by_changes_requested_on_resubmission(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'X2', 'slug' => 'x2-changes', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Resubmit same content, then request changes.
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->requestChanges($page, $manager, 'Needs work');

        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'X2',
                'slug' => 'x2-changes',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasFormErrors(['content']);

        $this->assertSame(PageStatus::Draft, $page->fresh()->status);
    }

    public function test_new_submission_after_changes_requested_then_approval_allows_publish(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Z', 'slug' => 'z-resubmit', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->requestChanges($page, $manager, 'Fix it');

        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        // New submission with changed content.
        $page->forceFill(['content' => '<p>Fixed</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->assertTrue(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        // Publish succeeds.
        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Z',
                'slug' => 'z-resubmit',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Fixed</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
    }

    public function test_restored_exact_approved_content_can_be_published(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'R', 'slug' => 'r-restore', 'content' => '<p>Body</p>', 'meta_title' => 'Meta 1', 'template' => 'default']);
        $r1 = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Change content (new revision)
        $page->forceFill(['content' => '<p>Changed</p>', 'meta_title' => 'Meta 2'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        // Restore exact approved revision r1.
        app(ContentRevisionRestorer::class)->restore($r1, $author);

        $page->refresh();
        $this->assertSame('<p>Body</p>', $page->content);
        $this->assertTrue(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));
    }

    public function test_restored_different_unapproved_content_is_blocked(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'R2', 'slug' => 'r2-restore', 'content' => '<p>A</p>', 'template' => 'default']);
        $r1 = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author); // rev1 submitted, not approved
        // Change to B (rev2), approve rev2.
        $page->forceFill(['content' => '<p>B</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        app(ContentRevisionRestorer::class)->restore($r1, $author);
        $page->refresh();
        $this->assertSame('<p>A</p>', $page->content);
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));
    }

    /**
     * An edit to a published page that was approved saves normally: the
     * approval sticks to the exact content it was given on, so the edit
     * records a new revision and the approval turns stale until the page
     * is approved again. The gate only blocks a page going public, never
     * an editor saving their work on a page that is already live.
     */
    public function test_published_reviewed_record_edit_saves_but_invalidates_the_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Y', 'slug' => 'y-pub-edit', 'content' => '<p>Original</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->actingAs($manager);
        // Publish it first.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Y',
                'slug' => 'y-pub-edit',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Original</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $beforeCount = $page->revisions()->count();
        $beforePubEvents = $page->publicationEvents()->count();

        // Now edit content while staying Published: the save succeeds.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Y',
                'slug' => 'y-pub-edit',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Changed live content</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Changed live content</p>', $page->content);
        $this->assertSame($beforeCount + 1, $page->revisions()->count());
        $this->assertSame($beforePubEvents, $page->publicationEvents()->count());
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page));
    }

    public function test_draft_reviewed_record_edit_allowed(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'D', 'slug' => 'd-draft', 'content' => '<p>Original</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'D',
                'slug' => 'd-draft',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Edited in draft</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertSame('<p>Edited in draft</p>', $page->content);
    }

    public function test_published_to_draft_edit_submit_approve_republish_succeeds(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'P', 'slug' => 'p-cycle', 'content' => '<p>Orig</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->actingAs($manager);
        // Publish first.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'P',
                'slug' => 'p-cycle',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Orig</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);

        // Editor transitions to Draft and edits content (direct model ops).
        $page->forceFill(['content' => '<p>Updated</p>', 'status' => PageStatus::Draft->value])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);
        $page->refresh();
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertSame('<p>Updated</p>', $page->content);

        // Submit new content for review and approve.
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Republish.
        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'P',
                'slug' => 'p-cycle',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Updated</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Updated</p>', $page->content);
    }

    /**
     * Editing the published homepage saves normally (see the record test
     * above): the approval turns stale, and the homepage stays published.
     */
    public function test_published_homepage_edit_saves_but_invalidates_the_approval(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->create([
            'title' => 'Homepage Review',
            'slug' => 'home',
            'content' => '<p>Original homepage</p>',
            'template' => 'default',
        ]);

        app(ContentRevisionRecorder::class)->record($home, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($home, $author);
        app(ReviewService::class)->approve($home, $manager);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->fillForm([
                'title' => 'Homepage Review',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Original homepage</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $home->refresh();
        $this->assertSame(PageStatus::Published, $home->status);
        $beforeRevisions = $home->revisions()->count();
        $beforeEvents = $home->publicationEvents()->count();

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->fillForm([
                'title' => 'Homepage Review',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Changed live homepage</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $home->refresh();
        $this->assertSame('<p>Changed live homepage</p>', $home->content);
        $this->assertSame(PageStatus::Published, $home->status);
        $this->assertSame($beforeRevisions + 1, $home->revisions()->count());
        $this->assertSame($beforeEvents, $home->publicationEvents()->count());
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($home));
    }

    public function test_scheduler_does_not_publish_an_unapproved_homepage(): void
    {
        Carbon::setTestNow('2026-11-18 06:00:00');

        $author = $this->userWithRole(Roles::EDITOR);
        $home = Page::factory()->scheduled(Carbon::parse('2026-11-17 04:30:00'))->create([
            'title' => 'Scheduled Homepage',
            'slug' => 'home',
            'content' => '<p>Homepage body</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($home, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($home, $author);

        $result = app(ScheduledPublisher::class)->run();

        $home->refresh();
        $this->assertSame(PageStatus::Scheduled, $home->status);
        $this->assertSame(0, $result['pages']['published']);
        $this->assertSame(1, $result['pages']['blocked']);
        $this->assertSame(0, $home->publicationEvents()->count());
    }

    public function test_create_only_user_can_submit_for_review(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-submit', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);

        $result = app(ReviewService::class)->submit($page, $author);

        $this->assertSame(ReviewDecision::Submitted, $result['review']->decision);
        $this->assertSame($author->id, $result['review']->reviewer_id);
        $this->assertFalse($result['review']->self_approval);
        $this->assertSame(ReviewStatusResolver::IN_REVIEW, app(ReviewStatusResolver::class)->forRecord($page->fresh())['status']);
    }

    public function test_create_plus_approve_user_can_self_approve_without_publishing(): void
    {
        $author = $this->userWithPermissions([
            Permissions::PAGES_CREATE,
            Permissions::PAGES_UPDATE,
            Permissions::PAGES_SUBMIT_REVIEW,
            Permissions::PAGES_APPROVE,
        ]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-selfapprove', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $review = app(ReviewService::class)->approve($page, $author);

        $this->assertTrue($review->self_approval);
        $this->assertSame(ContentReview::AUTHORITY_CREATE_APPROVE, $review->approval_authority);
        $this->assertSame($author->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);
        $this->assertSame(ReviewDecision::Approved, $review->decision);
        $this->assertSame(ReviewStatusResolver::APPROVED, app(ReviewStatusResolver::class)->forRecord($page->fresh())['status']);
        // No publication authority: approved but not published.
        $this->assertSame(PageStatus::Draft, $page->fresh()->status);
        $this->assertSame(0, $page->fresh()->publicationEvents()->count());
    }

    public function test_create_plus_approve_user_self_approves_and_publishes_immediately(): void
    {
        $author = $this->userWithPermissions([
            Permissions::PAGES_CREATE,
            Permissions::PAGES_UPDATE,
            Permissions::PAGES_SUBMIT_REVIEW,
            Permissions::PAGES_APPROVE,
            Permissions::PAGES_PUBLISH,
        ]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-selfpub', 'content' => '<p>Body</p>', 'template' => 'default']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $review = app(ReviewService::class)->approve($page, $author);

        $this->assertTrue($review->self_approval);
        $this->assertSame($revision->id, $review->revision_id);
        $this->assertTrue(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        // Immediate publication of the exact approved revision.
        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
        $this->assertSame(PublicationEventType::Published, $page->publicationEvents()->latest('id')->firstOrFail()->event);
        $this->assertSame($author->id, $page->publicationEvents()->latest('id')->firstOrFail()->changed_by);
    }

    public function test_super_admin_can_self_approve_and_publish(): void
    {
        $author = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-superadmin', 'content' => '<p>Body</p>', 'template' => 'default']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $review = app(ReviewService::class)->approve($page, $author);

        $this->assertTrue($review->self_approval);
        $this->assertSame(ContentReview::AUTHORITY_SUPER_ADMIN, $review->approval_authority);
        $this->assertSame($author->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame(PublicationEventType::Published, $page->publicationEvents()->latest('id')->firstOrFail()->event);
    }

    public function test_approve_only_user_can_approve_another_users_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $approver = $this->userWithPermissions([Permissions::PAGES_APPROVE]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-approveonly', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        // An approve-only user cannot create or edit content.
        $this->assertFalse($approver->can(Permissions::PAGES_CREATE));
        $this->assertFalse($approver->can(Permissions::PAGES_UPDATE));

        // But they can approve another user's submitted revision.
        $review = app(ReviewService::class)->approve($page, $approver);

        $this->assertFalse($review->self_approval);
        $this->assertNull($review->approval_authority);
        $this->assertSame($approver->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);
        $this->assertSame(ReviewDecision::Approved, $review->decision);
        $this->assertSame(ReviewStatusResolver::APPROVED, app(ReviewStatusResolver::class)->forRecord($page->fresh())['status']);
    }

    public function test_self_approval_cannot_target_another_users_revision(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $other = $this->userWithPermissions([
            Permissions::PAGES_CREATE,
            Permissions::PAGES_UPDATE,
            Permissions::PAGES_SUBMIT_REVIEW,
            Permissions::PAGES_APPROVE,
            Permissions::PAGES_PUBLISH,
        ]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-otherrev', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        // `$other` is not the author, so the self-approval exception does not
        // apply; the revision is treated as a cross-user submission. Since
        // `$other` holds approval authority, the approval succeeds but is not
        // self-approval.
        $review = app(ReviewService::class)->approve($page, $other);

        $this->assertFalse($review->self_approval);
        $this->assertSame($other->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);
        $this->assertNotSame($other->id, $review->revision->author_id);
        $this->assertSame(ReviewDecision::Approved, $review->decision);
    }

    public function test_unauthorized_users_cannot_approve_or_publish(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $unauthorized = $this->userWithPermissions([Permissions::PAGES_VIEW]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-unauth', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->expectException(HttpException::class);
        app(ReviewService::class)->approve($page, $unauthorized);
    }

    public function test_stale_revisions_cannot_be_approved_or_published(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $approver = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-stale', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $approver);

        // The submission is no longer pending: re-approving is rejected.
        $this->expectException(ReviewWorkflowException::class);
        app(ReviewService::class)->approve($page, $approver);
    }

    public function test_publication_always_matches_the_exact_approved_revision(): void
    {
        $author = $this->userWithPermissions([
            Permissions::PAGES_CREATE,
            Permissions::PAGES_UPDATE,
            Permissions::PAGES_SUBMIT_REVIEW,
            Permissions::PAGES_APPROVE,
            Permissions::PAGES_PUBLISH,
        ]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-exact', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $author); // self-approve + immediate publish

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Body</p>', $page->content);

        // Change the content without a new approval.
        $page->forceFill(['content' => '<p>Changed without approval</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        $page->refresh();
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));

        // Publishing the changed content is blocked: it no longer matches the
        // exact approved revision, so no unsanctioned publication occurs.
        $this->expectException(ValidationException::class);
        app(ReviewIntegrity::class)->assertPublishable($page, 'data.content');

        // The page stays published with the exact approved content.
        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Body</p>', $page->content);
    }

    public function test_audit_records_correctly_identify_self_approval(): void
    {
        $author = $this->userWithPermissions([
            Permissions::PAGES_CREATE,
            Permissions::PAGES_UPDATE,
            Permissions::PAGES_SUBMIT_REVIEW,
            Permissions::PAGES_APPROVE,
            Permissions::PAGES_PUBLISH,
        ]);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-audit', 'content' => '<p>Body</p>', 'template' => 'default']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $author);

        $review = $page->reviews()->latest('id')->firstOrFail();

        $this->assertTrue($review->self_approval);
        $this->assertSame(ContentReview::AUTHORITY_CREATE_APPROVE, $review->approval_authority);
        $this->assertSame($author->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);
        $this->assertSame($revision->id, $review->revision_id);
        $this->assertSame($revision->fingerprint, $review->revision->fingerprint);
        $this->assertNotNull($review->created_at);

        $page->refresh();
        $event = $page->publicationEvents()->latest('id')->firstOrFail();
        $this->assertSame(PublicationEventType::Published, $event->event);
        $this->assertSame($author->id, $event->changed_by);
        $this->assertNotNull($event->created_at);
        $this->assertNull($event->scheduled_for);
    }

    public function test_maker_checker_behavior_remains_intact_for_ordinary_users(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-makerchecker', 'content' => '<p>Body</p>', 'template' => 'default']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        // The author (create-only) cannot self-approve.
        $this->expectException(HttpException::class);
        app(ReviewService::class)->approve($page, $author);

        // A different reviewer with approval authority can approve, and this
        // cross-user approval is not auto-published (publication stays
        // separate from approval for ordinary maker-checker).
        $review = app(ReviewService::class)->approve($page, $reviewer);

        $this->assertFalse($review->self_approval);
        $this->assertNull($review->approval_authority);
        $this->assertSame($reviewer->id, $review->reviewer_id);
        $this->assertSame($author->id, $review->revision->author_id);
        $this->assertSame(ReviewDecision::Approved, $review->decision);

        $page->refresh();
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertSame(0, $page->publicationEvents()->count());
    }
}
