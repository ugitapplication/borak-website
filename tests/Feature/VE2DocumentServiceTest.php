<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Documents\PageDocumentPersister;
use App\Support\Documents\PageDocumentService;
use App\Support\Documents\PageDocumentValidator;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewWorkflowException;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class VE2DocumentServiceTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    private function service(): PageDocumentService
    {
        return new PageDocumentService(
            app(PageDocumentValidator::class),
            app(PageDocumentPersister::class),
            app(ContentRevisionRecorder::class),
            app(ReviewService::class),
        );
    }

    private function actor(string $role = Roles::EDITOR): User
    {
        return $this->userWithRole($role);
    }

    private function blocksPage(User $actor, string $slug): Page
    {
        return Page::factory()->create([
            'title' => 'Test Page',
            'slug' => $slug,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'status' => PageStatus::Draft,
        ]);
    }

    private function ctaBlock(string $uuid, ?string $parentUuid = null): array
    {
        return [
            'uuid' => $uuid,
            'parent_uuid' => $parentUuid,
            'block_type' => 'cta',
            'sort_order' => 0,
            'config' => ['heading' => 'Test CTA', 'button_label' => 'Go', 'button_url' => '/contact'],
            'design' => null,
            'label' => null,
            'is_enabled' => true,
        ];
    }

    private function document(array $blocks): array
    {
        return ['blocks' => array_values($blocks)];
    }

    public function test_save_draft_creates_revision_with_branch_id(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-create');

        $result = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $this->assertNotEmpty($result['branch_id']);
        $this->assertNotEmpty($result['etag']);
        $this->assertSame(2, $page->fresh()->content_version);

        $revision = ContentRevision::query()->find($result['revision_id']);
        $this->assertNotNull($revision);
        $this->assertSame(ContentRevision::ORIGIN_SAVE, $revision->origin);
        $this->assertSame($result['branch_id'], $revision->branch_id);
        $this->assertSame($actor->getKey(), $revision->author_id);
    }

    public function test_multiple_saves_reuse_same_branch_id(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-reuse');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $result2 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]), $result1['etag']);

        $this->assertSame($result1['branch_id'], $result2['branch_id']);
        $this->assertNotSame($result1['revision_id'], $result2['revision_id']);
    }

    public function test_save_draft_resolves_active_branch_on_resume(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-resume');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        // Resume: resolve active branch should return the same branch head.
        $resumed = $this->service()->resolveActiveBranch($page, $actor);

        $this->assertNotNull($resumed);
        $this->assertSame($result1['revision_id'], $resumed->getKey());
        $this->assertSame($result1['branch_id'], $resumed->branch_id);
    }

    public function test_submission_closes_branch_and_new_save_starts_new_generation(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-submit');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        // Submit the branch head.
        $this->service()->submitForReview($page, $actor, 'Please review');

        // The branch head should now have a Submitted decision.
        $submitted = ContentRevision::query()->find($result1['revision_id']);
        $this->assertSame(ReviewDecision::Submitted, $submitted->latestDecision());

        // Active branch should now be null (no open generation).
        $this->assertNull($this->service()->resolveActiveBranch($page, $actor));

        // Next save starts a new generation with a new branch_id.
        $result2 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]));

        $this->assertNotSame($result1['branch_id'], $result2['branch_id']);
    }

    public function test_cannot_save_to_submitted_branch_head(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-immutable');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        // Submit the branch head.
        $this->service()->submitForReview($page, $actor, 'Please review');

        // Attempting to save to the submitted branch head should start a new
        // generation (new branch_id), not mutate the submitted revision.
        $result2 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]), $result1['etag']);

        $this->assertNotSame($result1['branch_id'], $result2['branch_id']);

        // The submitted revision must remain unchanged.
        $submitted = ContentRevision::query()->find($result1['revision_id']);
        $this->assertSame(ReviewDecision::Submitted, $submitted->latestDecision());
    }

    public function test_etag_mismatch_returns_409(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-etag');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        // Another session saves, changing the etag.
        $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]));

        // The original session's etag is now stale.
        $this->expectException(HttpResponseException::class);

        try {
            $this->service()->saveDraft($page, $actor, $this->document([
                $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa03'),
            ]), $result1['etag']);
        } catch (HttpResponseException $e) {
            $this->assertSame(409, $e->getResponse()->getStatusCode());
            throw $e;
        }
    }

    public function test_different_authors_get_independent_branches(): void
    {
        $authorA = $this->actor(Roles::EDITOR);
        $authorB = $this->actor(Roles::CONTENT_MANAGER);
        $page = $this->blocksPage($authorA, 'branch-multi-author');

        $resultA = $this->service()->saveDraft($page, $authorA, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $resultB = $this->service()->saveDraft($page, $authorB, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-4aaa-8aaa-aaaaaaaaaaa02'),
        ]));

        $this->assertNotSame($resultA['branch_id'], $resultB['branch_id']);

        // Each author sees only their own active branch.
        $branchA = $this->service()->resolveActiveBranch($page, $authorA);
        $branchB = $this->service()->resolveActiveBranch($page, $authorB);

        $this->assertNotNull($branchA);
        $this->assertNotNull($branchB);
        $this->assertSame($authorA->getKey(), $branchA->author_id);
        $this->assertSame($authorB->getKey(), $branchB->author_id);
    }

    public function test_submit_for_review_requires_active_branch(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-no-draft');

        $this->expectException(ReviewWorkflowException::class);

        $this->service()->submitForReview($page, $actor, 'Nothing to submit');
    }

    public function test_submit_for_review_on_already_submitted_branch_is_rejected(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-double-submit');

        $result1 = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $this->service()->submitForReview($page, $actor, 'First submit');

        $this->expectException(ReviewWorkflowException::class);

        $this->service()->submitForReview($page, $actor, 'Second submit');
    }

    public function test_unauthorized_save_draft_is_rejected(): void
    {
        $actor = $this->userWithRole(Roles::VIEWER);
        $page = $this->blocksPage($actor, 'branch-unauthorized');

        $this->expectException(HttpException::class);

        $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));
    }

    public function test_save_draft_rejects_non_blocks_page(): void
    {
        $actor = $this->actor();
        $page = Page::factory()->create(['content_type' => Page::CONTENT_TYPE_HTML, 'slug' => 'branch-html']);

        $this->expectException(ValidationException::class);

        $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));
    }

    public function test_canonical_baseline_is_resolved_by_fingerprint(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-baseline');

        // Create and publish the page to establish a canonical baseline.
        $page->forceFill(['status' => PageStatus::Published])->save();
        app(ContentRevisionRecorder::class)->record($page, $actor, 'Initial', ContentRevision::ORIGIN_CREATE);

        $revision = $this->service()->resolveCanonicalBaseline($page);

        $this->assertNotNull($revision);
        $this->assertSame(ContentRevision::ORIGIN_CREATE, $revision->origin);
    }

    public function test_branch_is_stale_after_publication_changes_baseline(): void
    {
        $actor = $this->actor();
        $page = $this->blocksPage($actor, 'branch-stale');

        $result = $this->service()->saveDraft($page, $actor, $this->document([
            $this->ctaBlock('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaa01'),
        ]));

        $branchHead = ContentRevision::query()->find($result['revision_id']);

        // Publish the page (simulate by creating a restore revision).
        $page->forceFill(['status' => PageStatus::Published])->save();
        app(ContentRevisionRecorder::class)->record($page, $actor, 'Publish', ContentRevision::ORIGIN_RESTORE);

        // The branch should now be stale.
        $this->assertTrue($this->service()->isBranchStale($page, $branchHead->fresh()));
    }
}
