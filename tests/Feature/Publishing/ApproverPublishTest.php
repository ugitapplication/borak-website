<?php

namespace Tests\Feature\Publishing;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Permissions;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Two-tier approval model (audit §2.7): the publish gate is purely
 * permission-based — any user holding the type's publish permission
 * publishes directly, whatever role they hold — and only a record with
 * "requires review" switched on enters the Submit → Approve flow.
 * Publishing by an approver stamps the approval.
 */
class ApproverPublishTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function createProject(array $overrides = []): Project
    {
        $category = ProjectCategory::factory()->create();

        return Project::factory()->create(array_merge([
            'category_id' => $category->getKey(),
        ], $overrides));
    }

    public function test_unflagged_page_with_review_history_publishes_directly(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-history', 'content' => '<p>Body</p>', 'template' => 'default']);

        // The page once entered review — but it is not flagged, so review
        // history alone must never block publication again.
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->actingAs($manager);

        app(PublicationService::class)->publish($page, $manager);

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertTrue($page->isApproved());
        $this->assertSame($manager->getKey(), $page->approved_by);
    }

    public function test_editor_with_publish_permission_publishes_directly(): void
    {
        // The gate is purely permission-based: an Editor-role user who is
        // granted the publish permission publishes directly, with no
        // Submit/Approve detour. No role name is checked anywhere in the
        // publish path.
        $editor = $this->userWithRole(Roles::EDITOR);
        $editor->givePermissionTo(Permissions::PAGES_PUBLISH);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-editor-pub', 'content' => '<p>Body</p>', 'template' => 'default']);

        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            // Phase 2: Publish lives in the status card, not the header —
            // the card action is mounted with its schema context.
            ->call('mountAction', 'publish', [], ['schemaComponent' => 'form'])
            ->callMountedAction()
            ->assertHasNoErrors();

        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_editor_without_publish_permission_cannot_publish_but_can_edit_live(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'T',
            'slug' => 't-editor-live',
            'content' => '<p>Original</p>',
            'template' => 'default',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($editor);

        // Editing a live record succeeds: the edits are held as pending
        // and the public site keeps showing the old content.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'T',
                'slug' => 't-editor-live',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Edited by the editor</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertSame('<p>Original</p>', $page->content);
        $this->assertTrue(PendingChanges::hasPendingChanges($page));

        // But publishing is still gated: the card offers no Publish
        // changes button and the service refuses.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertDontSee('Publish changes');

        $this->expectException(AuthorizationException::class);

        app(PublicationService::class)->publishChanges($page->fresh(), $editor);
    }

    public function test_approver_publish_stamps_approval_on_page_project_and_person(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-stamp', 'content' => '<p>Body</p>', 'template' => 'default']);
        $project = $this->createProject(['short_description' => 'Ready.']);
        $person = Person::factory()->create();

        $this->actingAs($manager);

        app(PublicationService::class)->publish($page, $manager);
        app(PublicationService::class)->publish($project, $manager);
        app(PublicationService::class)->publish($person, $manager);

        foreach ([$page, $project, $person] as $record) {
            $record->refresh();

            $this->assertTrue($record->isApproved());
            $this->assertSame($manager->getKey(), $record->approved_by);
            $this->assertNotNull($record->approved_at);
        }
    }

    public function test_pending_save_voids_the_approval_stamp(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-void', 'content' => '<p>Original</p>', 'template' => 'default']);

        $this->actingAs($manager);

        app(PublicationService::class)->publish($page, $manager);

        $this->assertTrue($page->fresh()->isApproved());

        // Saving new edits on the live page voids the stamp: the approval
        // covered the old live content, not these edits.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'T',
                'slug' => 't-void',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Changed</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertFalse($page->isApproved());
        $this->assertNull($page->approved_by);
        $this->assertNull($page->approved_at);
    }

    public function test_super_admin_direct_publish_flow_after_review_history(): void
    {
        // HASAN's exact scenario: a Super Admin updating a page that once
        // entered review — Save → Publish changes → Confirm, three clicks,
        // no History & Review detour, no Submit, no Approve.
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-direct', 'content' => '<p>Original</p>', 'template' => 'default']);

        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // The publish service authorizes against the authenticated user,
        // so act as the manager for this publish.
        $this->actingAs($manager);

        app(PublicationService::class)->publish($page, $manager);

        $this->assertSame(PageStatus::Published, $page->fresh()->status);

        $this->actingAs($admin);

        // Save the edits, then publish them in the SAME session — the
        // exact three-click flow. The record goes Changed on save, the
        // live content stays untouched, and Publish changes publishes
        // directly with no review detour, even though the page once
        // entered review. This used to fail validation ("The selected
        // status is invalid."): after the save flips the record to
        // Changed, the form still holds "published", and Published was
        // neither an option nor an enabled status for a Changed record.
        // The form now keeps Published as a valid option for Changed
        // records, so the single-session flow works.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'T',
                'slug' => 't-direct',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Updated by the admin</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSee('Save changes')
            ->call('mountAction', 'publish_changes', [], ['schemaComponent' => 'form'])
            ->callMountedAction()
            ->assertHasNoErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Updated by the admin</p>', $page->content);
        $this->assertTrue($page->isApproved());
        $this->assertSame($admin->getKey(), $page->approved_by);
    }

    /**
     * A direct publish IS an approval of the exact content going live, so
     * the Saved-state panel must show it as current — not "Approval
     * outdated". Before the fix, the publish stamped the approval on the
     * record columns but never wrote a review event, so the panel (which
     * reads only the event log) kept reporting the older approval as
     * outdated even though the publisher had just approved this content.
     */
    public function test_direct_publish_after_changed_content_does_not_show_approval_outdated(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-direct-outdated', 'content' => '<p>Original</p>', 'template' => 'default']);

        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        $this->actingAs($manager);

        app(PublicationService::class)->publish($page, $manager);

        $this->actingAs($admin);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'T',
                'slug' => 't-direct-outdated',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Updated by the admin</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->call('mountAction', 'publish_changes', [], ['schemaComponent' => 'form'])
            ->callMountedAction()
            ->assertHasNoErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('<p>Updated by the admin</p>', $page->content);
        $this->assertTrue($page->isApproved());
        $this->assertSame($admin->getKey(), $page->approved_by);

        $summary = app(ReviewStatusResolver::class)->forRecord($page);

        $this->assertSame(ReviewStatusResolver::APPROVED, $summary['status']);
        $this->assertTrue($summary['current']);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertDontSee('Approval outdated');
    }

    public function test_changed_status_label_is_edits_pending(): void
    {
        $this->assertSame('Edits pending', PageStatus::Changed->label());
        $this->assertSame('Edits pending', PublicationStatus::Changed->label());
    }

    /**
     * Phase 2: the Save button says "Save changes" on every edit page —
     * saving never publishes, on a draft or on a live page, so the button
     * never promises a draft it is not making.
     */
    public function test_save_button_reads_save_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $draft = Page::factory()->create(['title' => 'D', 'slug' => 't-save-draft', 'content' => '<p>Body</p>', 'template' => 'default']);
        $live = Page::factory()->create([
            'title' => 'L',
            'slug' => 't-save-live',
            'content' => '<p>Body</p>',
            'template' => 'default',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $draft->getRouteKey()])
            ->assertSee('Save changes');

        Livewire::test(EditPage::class, ['record' => $live->getRouteKey()])
            ->assertSee('Save changes');
    }
}
