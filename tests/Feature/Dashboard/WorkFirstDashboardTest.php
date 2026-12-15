<?php

namespace Tests\Feature\Dashboard;

use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Widgets\AtAGlanceWidget;
use App\Filament\Widgets\NeedsAttentionWidget;
use App\Filament\Widgets\NewEnquiriesWidget;
use App\Filament\Widgets\RecentActivityWidget;
use App\Filament\Widgets\SiteHealthWidget;
use App\Models\Committee;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\InvestorDocument;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\PublicationEvent;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Reviews\ReviewService;
use App\Support\Roles;
use App\Support\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_dashboard_shows_merged_queue_enquiries_glance_and_activity(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // Waiting for approval: a page with a pending review submission,
        // an unapproved investor document, and a person whose approval
        // no longer matches the content (approved, then edited).
        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $admin);

        $document = InvestorDocument::factory()->create();

        $person = Person::factory()->create();
        app(ReviewService::class)->submit($person, $admin);
        app(ReviewService::class)->approve($person, $admin);
        $person->update(['name' => 'Changed Name']);

        Enquiry::factory()->count(2)->create();

        // Scheduled: one ready project, one page that still needs
        // approval, one project blocked by a missing short description.
        $scheduledProject = Project::factory()->create([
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

        Project::factory()->published()->create();

        // A draft page whose current content matches an approval, so
        // the Ready to publish group renders too. Cross-user approval:
        // an admin self-approving a page auto-publishes it, so the
        // submitter must be someone else.
        $submitter = User::factory()->create();
        $submitter->givePermissionTo([Permissions::PAGES_VIEW, Permissions::PAGES_UPDATE]);
        $readyPage = Page::factory()->create();
        app(ReviewService::class)->submit($readyPage, $submitter);
        app(ReviewService::class)->approve($readyPage, $admin);

        $this->actingAs($admin);

        $response = $this->get('/admin');
        $response->assertOk();
        // The dashboard widgets opt out of Filament's lazy loading, so
        // they render in the first payload; asserting their class names
        // proves the dashboard registers them.
        $response->assertSee('NeedsAttentionWidget');
        $response->assertSee('NewEnquiriesWidget');
        $response->assertSee('AtAGlanceWidget');
        $response->assertSee('RecentActivityWidget');
        $response->assertSee('SiteHealthWidget');
        $response->assertDontSee('DraftsAwaitingApprovalWidget');
        $response->assertDontSee('LiveEditsAwaitingPublicationWidget');
        $response->assertDontSee('ScheduledItemsWidget');
        $response->assertDontSee('PublishingHealthWidget');
        $response->assertDontSee('AccountWidget');
        $response->assertSee('New page');
        $response->assertSee('New project');
        $response->assertSee('View enquiries');

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Needs attention')
            ->assertSee('Waiting for approval')
            ->assertSee($page->title)
            ->assertSee($document->title)
            ->assertSee('Changed Name')
            ->assertSee('Ready to publish')
            ->assertSee($readyPage->title)
            ->assertSee('Scheduled')
            ->assertSee('Needs approval')
            ->assertSee('Blocked')
            ->assertSee($scheduledProject->name)
            ->assertSee("/admin/pages/{$page->getKey()}/edit");

        Livewire::test(NewEnquiriesWidget::class)
            ->assertSee('New enquiries')
            ->assertSee('2')
            ->assertSee('Reply')
            ->assertSee('/admin/enquiries?filters%5Bstatus%5D%5Bvalue%5D=new');

        Livewire::test(AtAGlanceWidget::class)
            ->assertSee('Published projects')
            ->assertSee('Published pages')
            ->assertSee('Published documents')
            ->assertSee('/admin/projects?filters%5Bpublication_status%5D%5Bvalue%5D=published');

        Livewire::test(RecentActivityWidget::class)
            ->assertSee('Recent activity')
            ->assertSee('submitted for approval')
            ->assertSee($page->title);

        Livewire::test(SiteHealthWidget::class)
            ->assertSee('Site health')
            ->assertSee('Google Analytics is not set up')
            ->assertSee('Mail is not configured');
    }

    public function test_ready_to_publish_group_shows_approved_records_only_to_publishers(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // A draft page whose current content matches an approval.
        // Cross-user approval: an admin self-approving a page
        // auto-publishes it, so the submitter must be someone else.
        $submitter = User::factory()->create();
        $submitter->givePermissionTo([Permissions::PAGES_VIEW, Permissions::PAGES_UPDATE]);
        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $submitter);
        app(ReviewService::class)->approve($page, $admin);

        $document = InvestorDocument::factory()->create([
            'publication_status' => PublicationStatus::Draft,
            'approved_by' => $admin->getKey(),
            'approved_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Ready to publish')
            ->assertSee($page->title)
            ->assertSee($document->title)
            ->assertDontSee('Waiting for approval');

        $editor = User::factory()->create();
        $editor->givePermissionTo([Permissions::PAGES_VIEW]);

        $this->actingAs($editor);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertDontSee('Ready to publish')
            ->assertSee('All clear');
    }

    public function test_editor_without_approve_permission_sees_only_own_submissions(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $editor = User::factory()->create();
        // submitReview is gated on pages.update, not on a separate
        // submit permission; the editor holds neither approve nor
        // publish for pages.
        $editor->givePermissionTo([Permissions::PAGES_VIEW, Permissions::PAGES_UPDATE]);

        $ownPage = Page::factory()->create();
        app(ReviewService::class)->submit($ownPage, $editor);

        $otherPage = Page::factory()->create();
        app(ReviewService::class)->submit($otherPage, $admin);

        $this->actingAs($editor);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Waiting for approval')
            ->assertSee($ownPage->title)
            ->assertSee('Submitted by you')
            ->assertDontSee($otherPage->title)
            ->assertDontSee('Ready to publish');
    }

    public function test_empty_dashboard_shows_designed_empty_states(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($admin);

        $response = $this->get('/admin');
        $response->assertOk();
        $response->assertSee('All clear');
        $response->assertSee('No new enquiries');
        $response->assertSee('No activity yet');
        $response->assertSee('Site health');

        Livewire::test(AtAGlanceWidget::class)
            ->assertSee('Published projects')
            ->assertSee('0');
    }

    public function test_widgets_only_show_records_the_user_may_view(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // The limited user submits the page themselves: without the
        // approve permission they see only their own submissions.
        $limited = User::factory()->create();
        $limited->givePermissionTo([Permissions::PAGES_VIEW, Permissions::PAGES_UPDATE]);

        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $limited);

        InvestorDocument::factory()->create();
        Enquiry::factory()->create();

        $this->actingAs($limited);

        $this->assertTrue(NeedsAttentionWidget::canView());
        $this->assertFalse(NewEnquiriesWidget::canView());
        $this->assertTrue(RecentActivityWidget::canView());

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee($page->title)
            ->assertDontSee('Investor document');

        Livewire::test(AtAGlanceWidget::class)
            ->assertSee('Published pages')
            ->assertDontSee('Published documents');

        Livewire::test(RecentActivityWidget::class)
            ->assertSee('submitted for approval')
            ->assertSee($page->title);
    }

    public function test_scheduled_rows_show_readiness_tags_per_viewer(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // A scheduled committee with no approval: the signed-in admin
        // holds the approve permission, so their own publish would stamp
        // the approval — it is Ready, not stuck needing approval.
        $committee = Committee::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        // A scheduled document with no approval, seen by an editor
        // who cannot approve: Needs approval.
        $document = InvestorDocument::factory()->create([
            'title' => 'Scheduled Document',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($admin);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Scheduled')
            ->assertSee('Ready')
            ->assertSee($committee->name)
            ->assertDontSee('Needs approval');

        $editor = User::factory()->create();
        $editor->givePermissionTo([
            Permissions::INVESTOR_DOCUMENTS_VIEW,
            Permissions::COMMITTEES_VIEW,
        ]);

        $this->actingAs($editor);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Needs approval')
            ->assertSee($document->title)
            ->assertDontSee('Ready');
    }

    public function test_at_a_glance_counts_live_records_and_links_to_filtered_lists(): void
    {
        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        // Two live projects: one Published, one Changed (a Changed
        // record's old content is what visitors see, so it counts).
        Project::factory()->published()->create();
        Project::factory()->create([
            'publication_status' => PublicationStatus::Changed,
            'published_at' => now()->subDay(),
        ]);

        Page::factory()->create(['status' => PageStatus::Published, 'published_at' => now()]);
        InvestorDocument::factory()->create([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
        JobApplication::factory()->create();

        Livewire::test(AtAGlanceWidget::class)
            ->assertSee('Published projects')
            ->assertSee('2')
            ->assertSee('Published pages')
            ->assertSee('Published documents')
            ->assertSee('Open applications')
            ->assertSee('/admin/projects?filters%5Bpublication_status%5D%5Bvalue%5D=published')
            ->assertSee('/admin/pages?filters%5Bstatus%5D%5Bvalue%5D=published');
    }

    public function test_recent_activity_shows_revisions_publications_enquiries_and_applications(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $page = Page::factory()->create();
        app(ReviewService::class)->submit($page, $admin);

        $project = Project::factory()->create();
        PublicationEvent::create([
            'eventable_type' => $project->getMorphClass(),
            'eventable_id' => $project->getKey(),
            'event' => PublicationEventType::Published,
            'changed_by' => $admin->getKey(),
        ]);

        $enquiry = Enquiry::factory()->create();
        $application = JobApplication::factory()->create();

        $this->actingAs($admin);

        Livewire::test(RecentActivityWidget::class)
            ->assertSee('Recent activity')
            ->assertSee('submitted for approval')
            ->assertSee($page->title)
            ->assertSee('published')
            ->assertSee($project->name)
            ->assertSee('sent an enquiry')
            ->assertSee($enquiry->name)
            ->assertSee('applied')
            ->assertSee($application->name);
    }

    public function test_dashboard_renders_when_activity_rows_point_at_a_deleted_model(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // Orphaned rows left behind when the GovernanceContent model
        // was deleted in PR #169: morphTo() throws "Class not found"
        // on them, which used to take down the whole dashboard.
        DB::table('content_revisions')->insert([
            'revisionable_type' => 'App\\Models\\GovernanceContent',
            'revisionable_id' => 1,
            'revision_number' => 1,
            'snapshot' => json_encode([]),
            'fingerprint' => str_repeat('a', 64),
            'author_id' => $admin->getKey(),
            'origin' => ContentRevision::ORIGIN_CREATE,
            'created_at' => now(),
        ]);

        PublicationEvent::create([
            'eventable_type' => 'App\\Models\\GovernanceContent',
            'eventable_id' => 1,
            'event' => PublicationEventType::Published,
            'changed_by' => $admin->getKey(),
        ]);

        $this->actingAs($admin);

        $this->get('/admin')->assertOk();

        Livewire::test(RecentActivityWidget::class)
            ->assertSee('Recent activity')
            ->assertSee('No activity yet');
    }

    public function test_site_health_hides_once_analytics_and_mail_are_configured(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $this->actingAs($admin);

        $this->assertTrue(SiteHealthWidget::canView());

        Livewire::test(SiteHealthWidget::class)
            ->assertSee('Google Analytics is not set up')
            ->assertSee('Mail is not configured');

        // Update the first settings row: the services read
        // SiteSetting::query()->first(), so a second row would be ignored.
        $settings = SiteSetting::query()->first() ?? new SiteSetting;
        $settings->forceFill([
            'google_analytics_measurement_id' => 'G-TEST123456',
            'mail_host' => 'smtp.example.test',
        ])->save();

        SettingsService::forget();

        $this->assertFalse(SiteHealthWidget::canView());
    }
}
