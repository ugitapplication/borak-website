<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Enums\ReviewDecision;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\PageHistory;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Reviews\ReviewService;
use App\Support\Reviews\ReviewStatusResolver;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 2 (One status) of the Pages create/edit rebuild (audit §4.3,
 * §4.9): the status card replaces the "Saved state" panel and the status
 * radio, one primary button per state, review actions in the card,
 * Unpublish as a text link, Save never publishes.
 */
class Phase2StatusCardTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_draft_card_for_editor_without_publish_permission_names_a_publisher_and_offers_submit(): void
    {
        $this->userWithRole(Roles::ADMINISTRATOR, ['name' => 'Rahim Publisher']);
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $html = html_entity_decode($this->editPageHtml($page, $editor), ENT_QUOTES);

        $this->assertStringContainsString('Only you can see this page.', $html);
        $this->assertStringContainsString('Only Rahim Publisher can publish this page — ask them, or press Submit for review.', $html);
        $this->assertStringContainsString('Submit for review', $html);
        $this->assertDoesNotMatchRegularExpression('/>\\s*Publish\\s*</', $html);
        $this->assertStringNotContainsString('Saved state', $html);
        $this->assertStringNotContainsString('type="radio"', $html);
    }

    public function test_draft_card_for_publisher_offers_publish_not_submit(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create();

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Only you can see this page.', $html);
        $this->assertMatchesRegularExpression('/>\\s*Publish\\s*</', $html);
        $this->assertStringNotContainsString('Submit for review', $html);
        $this->assertStringNotContainsString('Saved state', $html);
        $this->assertStringNotContainsString('type="radio"', $html);
    }

    public function test_draft_with_review_required_offers_submit_not_publish(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create(['requires_review' => true]);

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('It needs a reviewer’s OK before it can go live.', $html);
        $this->assertStringContainsString('Submit for review', $html);
        $this->assertDoesNotMatchRegularExpression('/>\\s*Publish\\s*</', $html);
    }

    public function test_published_card_has_no_button_and_take_down_link(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->published()->create(['published_at' => now()->subHour()]);

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Live since', $html);
        $this->assertStringContainsString('Visitors see this version.', $html);
        $this->assertStringContainsString('Take this page down', $html);
        $this->assertDoesNotMatchRegularExpression('/>\\s*Publish\\s*</', $html);
        $this->assertDoesNotMatchRegularExpression('/>\\s*Publish changes\\s*</', $html);
        $this->assertStringNotContainsString('Saved state', $html);
    }

    public function test_published_page_with_current_approval_shows_published_not_approved(): void
    {
        // Regression (browser, 2026-12-08): publishing stamps an approval
        // when the publisher can approve, so a just-published page carries
        // a current approval — and the card showed the Approved branch
        // ("Ready to go live." plus a bogus "Only ... can publish" note,
        // because the publish policy denies an already-live page) instead
        // of the Published branch. Live wins over Approved.
        $this->userWithRole(Roles::ADMINISTRATOR, ['name' => 'Rahim Publisher']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 't-live-approved', 'content' => '<p>Body</p>', 'template' => 'default']);

        $this->actingAs($admin);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('mountAction', 'publish', [], ['schemaComponent' => 'form'])
            ->callMountedAction()
            ->assertHasNoErrors();

        $this->assertSame(PageStatus::Published, $page->fresh()->status);
        $this->assertTrue($page->fresh()->isApproved());

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Live since', $html);
        $this->assertStringContainsString('Visitors see this version.', $html);
        $this->assertStringNotContainsString('Approved by', $html);
        $this->assertStringNotContainsString('Ready to go live.', $html);
        $this->assertStringNotContainsString('can publish this page', $html);
    }

    public function test_changed_card_offers_publish_changes_to_publisher_and_submit_to_editor(): void
    {
        $this->userWithRole(Roles::ADMINISTRATOR, ['name' => 'Rahim Publisher']);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR, ['name' => 'Zed Admin']);
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'status' => PageStatus::Changed,
            'published_at' => now()->subHour(),
        ]);

        $adminHtml = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Visitors see the version from', $adminHtml);
        $this->assertStringContainsString('Your edits are not live yet.', $adminHtml);
        $this->assertMatchesRegularExpression('/>\\s*Publish changes\\s*</', $adminHtml);

        $editorHtml = html_entity_decode($this->editPageHtml($page, $editor), ENT_QUOTES);

        $this->assertStringContainsString('Only Rahim Publisher can publish these edits — ask them, or press Submit for review.', $editorHtml);
        $this->assertStringContainsString('Submit for review', $editorHtml);
        $this->assertDoesNotMatchRegularExpression('/>\\s*Publish changes\\s*</', $editorHtml);
    }

    public function test_scheduled_card_offers_publish_now(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->scheduled(now()->addDay())->create();

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Scheduled to go live on', $html);
        $this->assertStringContainsString('Visitors cannot see it yet.', $html);
        $this->assertMatchesRegularExpression('/>\\s*Publish now\\s*</', $html);
    }

    public function test_in_review_card_shows_withdraw_to_submitter_and_approve_to_reviewer(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create();

        app(ContentRevisionRecorder::class)->record($page, $editor, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $editor, 'Please review');

        $editorHtml = html_entity_decode($this->editPageHtml($page, $editor), ENT_QUOTES);

        $this->assertStringContainsString('Waiting for a reviewer. You sent this on', $editorHtml);
        $this->assertStringContainsString('Withdraw', $editorHtml);
        $this->assertStringNotContainsString('Approve', $editorHtml);

        $adminHtml = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Waiting for a reviewer.', $adminHtml);
        $this->assertStringContainsString('Approve', $adminHtml);
        $this->assertStringContainsString('Request changes', $adminHtml);
        $this->assertStringNotContainsString('Withdraw', $adminHtml);
    }

    public function test_save_never_publishes_a_published_page(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->published()->create(['published_at' => now()->subHour(), 'template' => 'default']);

        $this->actingAs($admin);

        $html = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->set('data.title', 'Edited title')
            ->call('save')
            ->html();

        $this->assertSame(PageStatus::Changed, $page->fresh()->status);
        $this->assertStringContainsString('Your edits are not live yet.', html_entity_decode($html, ENT_QUOTES));
    }

    public function test_withdraw_returns_page_to_draft(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        app(ContentRevisionRecorder::class)->record($page, $editor, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $editor);

        $this->assertSame(ReviewStatusResolver::IN_REVIEW, app(ReviewStatusResolver::class)->forRecord($page->fresh())['status']);

        $review = app(ReviewService::class)->withdraw($page->fresh(), $editor);

        $this->assertSame(ReviewDecision::Withdrawn, $review->decision);
        $this->assertSame(ReviewStatusResolver::DRAFT, app(ReviewStatusResolver::class)->forRecord($page->fresh())['status']);
    }

    public function test_history_page_keeps_the_log_but_no_review_actions(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        $html = html_entity_decode(Livewire::test(PageHistory::class, ['record' => $page->getRouteKey()])->html(), ENT_QUOTES);

        $this->assertStringContainsString('Edit page', $html);
        $this->assertStringNotContainsString('Submit for review', $html);
        $this->assertStringNotContainsString('Request changes', $html);
    }

    private function editPageHtml(Page $page, User $actor): string
    {
        $this->actingAs($actor);

        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();
    }
}
