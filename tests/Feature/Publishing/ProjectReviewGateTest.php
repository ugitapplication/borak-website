<?php

namespace Tests\Feature\Publishing;

use App\Models\ContentRevision;
use App\Models\Project;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Fix 1 follow-up: the review gate for projects must run on the publish
 * path itself (PublicationService::readiness), exactly as it does for
 * pages — the old form-save gate lived on a draft→published save path
 * that never publishes any more.
 */
class ProjectReviewGateTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_flagged_project_without_matching_approval_is_blocked_from_publishing(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $approver = $this->userWithRole(Roles::SUPER_ADMIN);
        // Only a record with "requires review" switched on is gated into
        // the review workflow — review history alone never blocks.
        $project = Project::factory()->create(['requires_review' => true]);

        app(ContentRevisionRecorder::class)->record($project, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($project, $author);

        $this->actingAs($approver);

        $this->assertNotSame([], app(PublicationService::class)->readiness($project->fresh(), $approver));

        try {
            app(PublicationService::class)->publish($project, $approver);
            $this->fail('Publishing a reviewed project without a matching approval should be blocked.');
        } catch (ValidationException) {
            $this->assertTrue($project->fresh()->isDraft());
            $this->assertSame(0, $project->publicationEvents()->count());
        }
    }

    public function test_flagged_approved_project_publishes(): void
    {
        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $approver = $this->userWithRole(Roles::SUPER_ADMIN);
        $project = Project::factory()->create(['requires_review' => true]);

        app(ContentRevisionRecorder::class)->record($project, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($project, $author);
        app(ReviewService::class)->approve($project, $approver, 'Verified.');

        $this->actingAs($approver);

        $this->assertSame([], app(PublicationService::class)->readiness($project->fresh(), $approver));

        app(PublicationService::class)->publish($project, $approver);

        $this->assertTrue($project->fresh()->isPublished());
    }

    public function test_project_without_review_flag_publishes_by_permission(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $project = Project::factory()->create();

        $this->actingAs($manager);

        $this->assertSame([], app(PublicationService::class)->readiness($project->fresh(), $manager));

        app(PublicationService::class)->publish($project, $manager);

        $this->assertTrue($project->fresh()->isPublished());
    }
}
