<?php

namespace Tests\Feature\Dashboard;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Filament\Widgets\DraftsAwaitingApprovalWidget;
use App\Filament\Widgets\LiveEditsAwaitingPublicationWidget;
use App\Filament\Widgets\NewEnquiriesWidget;
use App\Filament\Widgets\PublishingHealthWidget;
use App\Filament\Widgets\ScheduledItemsWidget;
use App\Models\Committee;
use App\Models\Enquiry;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\ReviewService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class WorkFirstDashboardTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    public function test_dashboard_shows_work_queues_with_counts_and_links(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // Awaiting approval: a page with a pending review submission, an
        // unapproved investor document, and a person whose approval no
        // longer matches the content (approved, then edited).
        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $admin);

        InvestorDocument::factory()->create();

        $person = Person::factory()->create();
        app(ReviewService::class)->submit($person, $admin);
        app(ReviewService::class)->approve($person, $admin);
        $person->update(['name' => 'Changed Name']);

        // New enquiries.
        Enquiry::factory()->count(2)->create();

        // Scheduled: one ready project, one page that still needs
        // approval, one project blocked by a missing short description.
        Project::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $scheduledPage = Page::factory()->create([
            'status' => PageStatus::Scheduled,
            'published_at' => now()->addDay(),
            // Only a flagged record needs approval: an unflagged
            // scheduled page publishes by permission.
            'requires_review' => true,
        ]);
        app(ReviewService::class)->submit($scheduledPage, $admin);

        Project::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
            'short_description' => '',
        ]);

        // One published project for the health widget.
        Project::factory()->published()->create();

        $this->actingAs($admin);

        $response = $this->get('/admin');
        $response->assertOk();
        // The work-queue widgets opt out of Filament's lazy loading, so
        // they render in the first payload; asserting their class names
        // proves the dashboard registers them.
        $response->assertSee('DraftsAwaitingApprovalWidget');
        $response->assertSee('NewEnquiriesWidget');
        $response->assertSee('ScheduledItemsWidget');
        $response->assertSee('PublishingHealthWidget');
        $response->assertSee('AccountWidget');

        Livewire::test(DraftsAwaitingApprovalWidget::class)
            ->assertSee('Pages')
            ->assertSee('People')
            ->assertSee('Investor documents')
            ->assertSee('/admin/pages?tableFilters%5Bstatus%5D%5Bvalue%5D=draft')
            ->assertSee('/admin/investor-documents?tableFilters%5Bpublication_status%5D%5Bvalue%5D=draft');

        Livewire::test(NewEnquiriesWidget::class)
            ->assertSee('New enquiries')
            ->assertSee('2')
            ->assertSee('/admin/enquiries?tableFilters%5Bstatus%5D%5Bvalue%5D=new');

        Livewire::test(ScheduledItemsWidget::class)
            ->assertSee('Ready to publish')
            ->assertSee('Needs approval')
            ->assertSee('Blocked')
            ->assertSee('1 project')
            ->assertSee('1 page')
            ->assertSee('/admin/projects?tableFilters%5Bpublication_status%5D%5Bvalue%5D=scheduled')
            ->assertSee('/admin/pages?tableFilters%5Bstatus%5D%5Bvalue%5D=scheduled');

        Livewire::test(PublishingHealthWidget::class)
            ->assertSee('Projects published')
            ->assertSee('Pages published')
            ->assertSee('Draft 0 · Scheduled 2')
            ->assertSee('Draft 1 · Scheduled 1');
    }

    public function test_live_edits_widget_counts_changed_records_and_drafts_widget_does_not(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // A Changed page with a pending review submission.
        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $admin);
        $page->forceFill(['status' => PageStatus::Changed, 'published_at' => now()->subDay()])->save();

        // A Changed investor document with no approval stamped.
        InvestorDocument::factory()->create([
            'publication_status' => PublicationStatus::Changed,
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($admin);

        // The drafts widget must not count live records with pending edits.
        $this->assertFalse(DraftsAwaitingApprovalWidget::canView());

        // The live-edits widget counts them, linking to the Changed filter.
        $this->assertTrue(LiveEditsAwaitingPublicationWidget::canView());

        Livewire::test(LiveEditsAwaitingPublicationWidget::class)
            ->assertSee('Live records with unpublished edits')
            ->assertSee('Pages')
            ->assertSee('Investor documents')
            ->assertSee('/admin/pages?tableFilters%5Bstatus%5D%5Bvalue%5D=changed')
            ->assertSee('/admin/investor-documents?tableFilters%5Bpublication_status%5D%5Bvalue%5D=changed');
    }

    public function test_empty_dashboard_hides_all_queue_widgets(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($admin);

        $this->assertFalse(DraftsAwaitingApprovalWidget::canView());
        $this->assertFalse(NewEnquiriesWidget::canView());
        $this->assertFalse(ScheduledItemsWidget::canView());
        $this->assertFalse(PublishingHealthWidget::canView());

        $response = $this->get('/admin');
        $response->assertOk();
        $response->assertDontSee('Drafts awaiting approval');
        $response->assertDontSee('New enquiries');
        $response->assertDontSee('Scheduled items');
        $response->assertDontSee('Publishing health');
    }

    public function test_widgets_only_count_records_the_user_may_view(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $admin);

        InvestorDocument::factory()->create();
        Enquiry::factory()->create();

        $limited = User::factory()->create();
        $limited->givePermissionTo([Permissions::PAGES_VIEW]);

        $this->actingAs($limited);

        $this->assertTrue(DraftsAwaitingApprovalWidget::canView());
        $this->assertFalse(NewEnquiriesWidget::canView());

        // Only the page the user may view is counted; the unapproved
        // document and the new enquiry are invisible to them.
        Livewire::test(DraftsAwaitingApprovalWidget::class)
            ->assertSee('Pages')
            ->assertDontSee('Investor documents');
    }

    public function test_scheduled_item_needing_approval_is_not_counted_as_ready_or_blocked(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // A scheduled committee with no approval: the signed-in admin
        // holds the approve permission, so their own publish would stamp
        // the approval — it is Ready, not stuck needing approval.
        Committee::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        // A scheduled governance page with no approval, seen by an editor
        // who cannot approve: Needs approval.
        $governance = GovernanceContent::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($admin);

        Livewire::test(ScheduledItemsWidget::class)
            ->assertSee('Ready to publish')
            ->assertSee('1 committee')
            ->assertDontSee('Needs approval');

        $editor = User::factory()->create();
        $editor->givePermissionTo([
            Permissions::GOVERNANCE_CONTENTS_VIEW,
            Permissions::COMMITTEES_VIEW,
        ]);

        $this->actingAs($editor);

        Livewire::test(ScheduledItemsWidget::class)
            ->assertSee('Needs approval')
            ->assertSee('1 governance page')
            ->assertDontSee('Ready to publish');
    }
}
