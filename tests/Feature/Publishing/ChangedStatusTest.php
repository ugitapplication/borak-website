<?php

namespace Tests\Feature\Publishing;

use App\Enums\GovernanceContentPage;
use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\ListCommittees;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Widgets\AtAGlanceWidget;
use App\Filament\Widgets\NeedsAttentionWidget;
use App\Filament\Widgets\WorkQueueStatsWidget;
use App\Models\Committee;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Support\Reviews\ReviewService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ChangedStatusTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_filter_options_include_changed_but_save_options_do_not(): void
    {
        // Changed is a filter value, never a status an editor can choose
        // on save: the save form offers Draft only.
        $this->assertArrayHasKey('changed', PublicationStatus::filterOptions());
        $this->assertArrayHasKey('changed', PageStatus::filterOptions());
        $this->assertArrayNotHasKey('changed', PublicationStatus::options());
        $this->assertArrayNotHasKey('changed', PageStatus::options());
    }

    public function test_each_publishable_list_renders_with_a_changed_record(): void
    {
        // N1 regression: the status-badge colour match had no Changed
        // arm, so every publishable list 500'd as soon as one record
        // was Changed. The badge renders the enum label, "Edits
        // pending", not the literal status name.
        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        Page::factory()->create(['status' => PageStatus::Changed, 'published_at' => now()->subDay()]);
        Project::factory()->create(['publication_status' => PublicationStatus::Changed, 'published_at' => now()->subDay()]);
        Person::factory()->create(['publication_status' => PublicationStatus::Changed, 'published_at' => now()->subDay()]);
        Committee::factory()->create(['publication_status' => PublicationStatus::Changed, 'published_at' => now()->subDay()]);
        InvestorDocument::factory()->create(['publication_status' => PublicationStatus::Changed, 'published_at' => now()->subDay()]);
        GovernanceContent::factory()->create(['page' => GovernanceContentPage::CodeOfConduct, 'publication_status' => PublicationStatus::Changed, 'published_at' => now()->subDay()]);

        Livewire::test(ListPages::class)->assertOk()->assertSee('Edits pending');
        Livewire::test(ListProjects::class)->assertOk()->assertSee('Edits pending');
        Livewire::test(ListPeople::class)->assertOk()->assertSee('Edits pending');
        Livewire::test(ListCommittees::class)->assertOk()->assertSee('Edits pending');
        Livewire::test(ListInvestorDocuments::class)->assertOk()->assertSee('Edits pending');
        Livewire::test(ListGovernanceContents::class)->assertOk()->assertSee('Edits pending');
    }

    public function test_publication_panel_labels_a_changed_record_as_live_with_unpublished_edits(): void
    {
        // N2 regression: the panel called a Changed record "Already
        // published", hiding that edits are waiting. Phase 2: the old
        // panel is replaced by the status card, which says the same
        // thing in the editor's words — visitors see the old version,
        // the edits are not live yet.
        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        $page = Page::factory()->create(['status' => PageStatus::Changed, 'published_at' => now()->subDay()]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertOk()
            ->assertSee('Visitors see the version from')
            ->assertSee('Your edits are not live yet.');
    }

    public function test_changed_unapproved_records_count_as_awaiting_approval(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        // Maker-checker: a Changed committee with no approval stamped.
        Committee::factory()->create([
            'publication_status' => PublicationStatus::Changed,
            'published_at' => now()->subDay(),
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $this->assertSame(1, WorkQueueStatsWidget::awaitingApprovalCount(Committee::class, 'publication_status'));

        // Review workflow: a Changed person whose approval no longer
        // matches the content (approved, then edited).
        $person = Person::factory()->create();
        app(ReviewService::class)->submit($person, $admin);
        app(ReviewService::class)->approve($person, $admin);
        $person->update(['name' => 'Changed Name', 'publication_status' => PublicationStatus::Changed]);

        $this->assertSame(1, WorkQueueStatsWidget::awaitingReviewCount(Person::class, 'publication_status'));

        $this->actingAs($admin);

        Livewire::test(NeedsAttentionWidget::class)
            ->assertSee('Waiting for approval')
            ->assertSee('Committee')
            ->assertSee('Leadership record');
    }

    public function test_publishing_health_counts_changed_as_live(): void
    {
        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        // Only a Changed project exists — no Published one — so the
        // "Published projects" stat showing 1 proves a Changed record
        // counts as live.
        Project::factory()->create([
            'publication_status' => PublicationStatus::Changed,
            'published_at' => now()->subDay(),
        ]);

        Livewire::test(AtAGlanceWidget::class)
            ->assertSee('Published projects')
            ->assertSee('1');
    }
}
