<?php

namespace Tests\Feature\Publishing;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\Committees\Pages\ListCommittees;
use App\Filament\Resources\GovernanceContents\Pages\CreateGovernanceContent;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\ContentRevision;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Fix 5: scheduling is unified across the four remaining types — people,
 * committees, investor documents and governance pages. Each can be
 * scheduled from its form, shows its publication time in its list, and
 * is published by the scheduler only when approved.
 */
class FlagTypeSchedulingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
        Carbon::setTestNow('2026-11-18 06:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_content_manager_can_schedule_an_investor_document_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $type = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Annual Report 2023-24',
                'type_id' => $type->getKey(),
                'fiscal_year_start' => 2024,
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Annual Report 2023-24')->firstOrFail();

        $this->assertSame(PublicationStatus::Scheduled, $document->publication_status);
        $this->assertSame('2026-11-20 04:30:00', $document->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertTrue($document->isApproved());
        $this->assertSame($manager->getKey(), $document->approved_by);

        $event = $document->publicationEvents()->firstOrFail();

        $this->assertSame(PublicationEventType::Scheduled, $event->event);
        $this->assertSame($manager->getKey(), $event->changed_by);
    }

    public function test_content_manager_can_schedule_a_committee_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        // The migration seeds the audit type; reuse it instead of
        // creating a second one with the same name.
        $type = CommitteeType::query()->where('name', 'Audit Committee')->firstOrFail();

        $this->actingAs($manager);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'committee_type_id' => (string) $type->getKey(),
                'charter' => 'Oversees financial reporting.',
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('name', 'Audit Committee')->firstOrFail();

        $this->assertSame(PublicationStatus::Scheduled, $committee->publication_status);
        $this->assertSame('2026-11-20 04:30:00', $committee->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertTrue($committee->isApproved());

        $this->assertSame(
            PublicationEventType::Scheduled,
            $committee->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_content_manager_can_schedule_a_governance_page_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateGovernanceContent::class)
            ->fillForm([
                'page' => GovernanceContentPage::CodeOfConduct->value,
                'statement' => '<p>Board-approved statement.</p>',
                'topics' => [
                    ['title' => 'Conflict of Interest', 'summary' => 'Act in the company’s best interests.'],
                ],
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $content = GovernanceContent::query()->where('page', GovernanceContentPage::CodeOfConduct->value)->firstOrFail();

        $this->assertSame(PublicationStatus::Scheduled, $content->publication_status);
        $this->assertSame('2026-11-20 04:30:00', $content->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertTrue($content->isApproved());

        $this->assertSame(
            PublicationEventType::Scheduled,
            $content->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_content_manager_can_schedule_a_leadership_record_in_the_publication_timezone(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        // The migration seeds the board group; reuse it instead of
        // creating a second one with the same slug.
        $board = LeadershipGroup::board() ?? LeadershipGroup::factory()->board()->create();

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Ayesha Rahman',
                'position_title' => 'Chairman',
                'memberships' => [
                    ['leadership_group_id' => $board->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'bio' => 'A verified professional biography.',
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-20 10:30:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Ayesha Rahman')->firstOrFail();

        $this->assertSame(PublicationStatus::Scheduled, $person->publication_status);
        $this->assertSame('2026-11-20 04:30:00', $person->published_at?->utc()->format('Y-m-d H:i:s'));

        $this->assertSame(
            PublicationEventType::Scheduled,
            $person->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_scheduling_requires_a_future_datetime(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $type = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Past Document',
                'type_id' => $type->getKey(),
                'fiscal_year_start' => 2024,
                'publication_status' => PublicationStatus::Scheduled->value,
                'scheduled_for' => '2026-11-17 10:30:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['scheduled_for']);

        $this->assertDatabaseMissing('investor_documents', ['title' => 'Past Document']);
    }

    public function test_scheduler_publishes_due_flag_type_records_only_when_approved(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        $approver = $this->userWithRole(Roles::CONTENT_MANAGER);
        $due = Carbon::parse('2026-11-20 10:00:00');

        $approvedDocument = InvestorDocument::factory()->create([
            'title' => 'Approved document',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
            'fiscal_year_start' => 2024,
            'media_id' => Media::factory()->document()->create([
                'visibility' => Media::VISIBILITY_PUBLIC,
            ])->getKey(),
        ]);
        $unapprovedDocument = InvestorDocument::factory()->create([
            'title' => 'Unapproved document',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => null,
            'approved_at' => null,
            'fiscal_year_start' => 2024,
        ]);

        $approvedCommittee = Committee::factory()->create([
            'name' => 'Approved Committee',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
        $unapprovedCommittee = Committee::factory()->create([
            'name' => 'Unapproved Committee',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $approvedContent = GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
        $unapprovedContent = GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::Compliance,
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $result = app(ScheduledPublisher::class)->run();

        $this->assertSame(1, $result['investor_documents']['published']);
        $this->assertSame(1, $result['investor_documents']['blocked']);
        $this->assertSame(0, $result['investor_documents']['failed']);
        $this->assertSame(1, $result['committees']['published']);
        $this->assertSame(1, $result['committees']['blocked']);
        $this->assertSame(0, $result['committees']['failed']);
        $this->assertSame(1, $result['governance_contents']['published']);
        $this->assertSame(1, $result['governance_contents']['blocked']);
        $this->assertSame(0, $result['governance_contents']['failed']);

        $this->assertSame(PublicationStatus::Published, $approvedDocument->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Scheduled, $unapprovedDocument->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Published, $approvedCommittee->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Scheduled, $unapprovedCommittee->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Published, $approvedContent->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Scheduled, $unapprovedContent->fresh()->publication_status);

        $this->assertSame(
            PublicationEventType::AutoPublished,
            $approvedDocument->publicationEvents()->firstOrFail()->event,
        );
        $this->assertSame(
            PublicationEventType::AutoPublished,
            $approvedCommittee->publicationEvents()->firstOrFail()->event,
        );
        $this->assertSame(
            PublicationEventType::AutoPublished,
            $approvedContent->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_scheduler_publishes_a_due_leadership_record_and_blocks_an_unapproved_review(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        $person = Person::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => Carbon::parse('2026-11-20 10:00:00'),
        ]);

        $author = $this->userWithRole(Roles::CONTENT_MANAGER);
        $reviewed = Person::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => Carbon::parse('2026-11-20 10:00:00'),
        ]);
        app(ContentRevisionRecorder::class)->record($reviewed, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($reviewed, $author);

        $result = app(ScheduledPublisher::class)->run();

        $this->assertSame(1, $result['people']['published']);
        $this->assertSame(1, $result['people']['blocked']);
        $this->assertSame(0, $result['people']['failed']);

        $this->assertSame(PublicationStatus::Published, $person->fresh()->publication_status);
        $this->assertSame(PublicationStatus::Scheduled, $reviewed->fresh()->publication_status);
        $this->assertSame(
            PublicationEventType::AutoPublished,
            $person->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_lists_show_the_publication_time(): void
    {
        $approver = $this->userWithRole(Roles::CONTENT_MANAGER);
        $due = Carbon::parse('2026-11-20 04:30:00');

        InvestorDocument::factory()->create([
            'title' => 'Scheduled document',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
            'fiscal_year_start' => 2024,
        ]);
        Committee::factory()->create([
            'name' => 'Scheduled Committee',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
        GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);
        Person::factory()->create([
            'name' => 'Scheduled Person',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => $due,
        ]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(ListInvestorDocuments::class)
            ->assertOk()
            ->assertTableColumnVisible('published_at')
            ->assertSee('Nov 20, 2026');
        Livewire::test(ListCommittees::class)
            ->assertOk()
            ->assertTableColumnVisible('published_at')
            ->assertSee('Nov 20, 2026');
        Livewire::test(ListGovernanceContents::class)
            ->assertOk()
            ->assertTableColumnVisible('published_at')
            ->assertSee('Nov 20, 2026');
        Livewire::test(ListPeople::class)
            ->assertOk()
            ->assertTableColumnVisible('published_at')
            ->assertSee('Nov 20, 2026');
    }
}
