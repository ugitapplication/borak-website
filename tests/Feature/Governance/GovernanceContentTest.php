<?php

namespace Tests\Feature\Governance;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\GovernanceContents\GovernanceContentResource;
use App\Filament\Resources\GovernanceContents\Pages\CreateGovernanceContent;
use App\Filament\Resources\GovernanceContents\Pages\EditGovernanceContent;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\Person;
use App\Models\User;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class GovernanceContentTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_code_of_conduct_page_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('Code of Conduct')
            ->assertSee('The Code of Conduct is not published yet')
            ->assertSee('The Code of Conduct will be published here once approved.');
    }

    public function test_code_of_conduct_page_renders_the_published_statement_topics_and_document(): void
    {
        $document = $this->documentWithFile([
            'title' => 'Code of Conduct 2024',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);

        GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>We do business with integrity.</p>',
            'topics' => [
                ['title' => 'Conflict of Interest', 'summary' => 'Put the company first.'],
                ['title' => 'Fair Dealing', 'summary' => 'Deal fairly with everyone.'],
            ],
            'document_id' => $document->getKey(),
        ]);

        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('We do business with integrity.', false)
            ->assertSee('Major Issues or Guidelines Contained in the Code of Conduct')
            ->assertSee('Conflict of Interest')
            ->assertSee('Fair Dealing')
            ->assertSee('01')
            ->assertSee('02')
            ->assertSee('Code of Conduct 2024')
            ->assertSee(route('investors.documents.download', ['document' => $document->getKey()]), false)
            ->assertDontSee('Topics covered')
            ->assertDontSee('The Code of Conduct is not published yet');
    }

    public function test_code_of_conduct_page_does_not_show_a_draft_record(): void
    {
        GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>Draft statement nobody should see.</p>',
        ]);

        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('The Code of Conduct is not published yet')
            ->assertDontSee('Draft statement nobody should see.');
    }

    public function test_code_of_conduct_type_routes_to_the_new_page(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $this->assertSame('governance.code-of-conduct', $type->hubRouteName());
    }

    public function test_compliance_page_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('Compliance')
            ->assertSee('The Corporate Governance Statement is not published yet');
    }

    public function test_compliance_page_renders_the_published_statement_framework_and_board_count(): void
    {
        Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::Compliance,
            'statement' => '<p>We govern with transparency.</p>',
            'framework_text' => '<p>We follow the BSEC Corporate Governance Code.</p>',
        ]);

        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('We govern with transparency.', false)
            ->assertSee('We follow the BSEC Corporate Governance Code.', false)
            ->assertSee('The board has 1 director')
            ->assertSee('Meet the board')
            ->assertDontSee('The Corporate Governance Statement is not published yet');
    }

    public function test_compliance_page_keeps_the_policies_and_committees_lists(): void
    {
        $policy = InvestorDocument::factory()->published()->create([
            'title' => 'Whistleblower Policy',
            'type_id' => InvestorDocumentType::query()->where('slug', 'policy')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('Whistleblower Policy')
            ->assertSee('Committees are not published yet');
    }

    /**
     * Another company's Code of Conduct copy reached a live record. The
     * clearing migration removes only the text carrying that company's
     * name: the UHRL statement goes, the genuine Borak topic stays, and
     * a record whose own statement never mentions the other company is
     * left untouched.
     */
    public function test_clearing_migration_removes_only_the_other_companys_code_of_conduct_text(): void
    {
        $content = GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>Code of Conduct of Unique Hotel &amp; Resorts PLC is designed to uphold fairness.</p>',
            'topics' => [
                ['title' => 'Ethical Standards', 'summary' => 'Act with integrity.'],
                ['title' => 'Unique Hotel policy', 'summary' => 'Copied from the other company.'],
            ],
        ]);

        $other = GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::Compliance,
            'statement' => '<p>We govern with transparency.</p>',
        ]);

        $migration = require database_path('migrations/2026_12_12_230000_clear_uhrl_code_of_conduct_text.php');
        $migration->up();

        $content->refresh();
        $other->refresh();

        $this->assertNull($content->statement);
        $this->assertSame(['Ethical Standards'], array_column($content->topicsList(), 'title'));
        $this->assertStringContainsString('We govern with transparency.', (string) $other->statement);
    }

    public function test_governance_content_form_saves_the_code_of_conduct_statement_topics_and_document(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $document = InvestorDocument::factory()->published()->create([
            'title' => 'Code of Conduct 2024',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);

        Livewire::test(CreateGovernanceContent::class)
            ->fillForm([
                'page' => GovernanceContentPage::CodeOfConduct->value,
                'statement' => '<p>We do business with integrity.</p>',
                'topics' => [
                    ['title' => 'Conflict of Interest', 'summary' => 'Put the company first.'],
                    ['title' => 'Fair Dealing', 'summary' => 'Deal fairly with everyone.'],
                ],
                'document_id' => $document->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $content = GovernanceContent::query()->ofPage(GovernanceContentPage::CodeOfConduct)->sole();

        $this->assertStringContainsString('We do business with integrity.', $content->statement);
        $this->assertSame('Conflict of Interest', $content->topicsList()[0]['title']);
        $this->assertSame('Fair Dealing', $content->topicsList()[1]['title']);
        $this->assertSame($document->getKey(), $content->document_id);
        $this->assertTrue($content->isDraft());
    }

    public function test_governance_content_form_refuses_a_draft_document(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $draftDocument = InvestorDocument::factory()->draft()->create([
            'title' => 'Code of Conduct draft',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);

        Livewire::test(CreateGovernanceContent::class)
            ->fillForm([
                'page' => GovernanceContentPage::CodeOfConduct->value,
                'statement' => '<p>We do business with integrity.</p>',
                'document_id' => $draftDocument->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['document_id']);

        $this->assertSame(0, GovernanceContent::query()->count());
    }

    public function test_editing_a_published_page_returns_it_to_draft_and_clears_the_approval(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $content = GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>Old statement.</p>',
        ]);

        $this->assertTrue($content->isApproved());

        Livewire::test(EditGovernanceContent::class, ['record' => $content->getKey()])
            ->fillForm([
                'statement' => '<p>New statement.</p>',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $content->refresh();

        $this->assertTrue($content->isDraft());
        $this->assertNull($content->approved_by);
        $this->assertNull($content->approved_at);
        $this->assertStringContainsString('New statement.', $content->statement);
    }

    /**
     * Saving an edit to a published governance page must succeed as
     * pending changes: the record goes Changed, the live statement stays
     * untouched, the approval is cleared, and the public page keeps
     * showing the old statement until Publish changes applies the edit.
     */
    public function test_editing_a_published_page_without_returning_it_to_draft_saves_as_pending_changes(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $content = GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>Old statement.</p>',
        ]);

        $this->assertTrue($content->isApproved());

        Livewire::test(EditGovernanceContent::class, ['record' => $content->getKey()])
            ->fillForm([
                'statement' => '<p>New statement.</p>',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $content->refresh();

        $this->assertSame(PublicationStatus::Changed, $content->publication_status);
        $this->assertStringContainsString('Old statement.', $content->statement);
        $this->assertTrue(PendingChanges::hasPendingChanges($content));
        $this->assertSame(
            '<p>New statement.</p>',
            PendingChanges::effectiveSnapshot($content)['fields']['statement'] ?? null,
        );
        $this->assertNull($content->approved_by);
        $this->assertNull($content->approved_at);
        $this->assertSame(PublicationEventType::Changed, $content->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('Old statement.')
            ->assertDontSee('New statement.');
    }

    public function test_navigation_badge_counts_governance_pages_awaiting_approval(): void
    {
        $this->assertNull(GovernanceContentResource::getNavigationBadge());

        $approver = User::factory()->create();

        GovernanceContent::factory()->create(['page' => GovernanceContentPage::CodeOfConduct]);
        // A real approval stamps both fields (see isApproved()): an
        // approved_by without an approved_at is not approved, so it
        // still counts as awaiting.
        GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::Compliance,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);

        $this->assertSame('1', GovernanceContentResource::getNavigationBadge());
        $this->assertSame('1 governance page awaiting approval', GovernanceContentResource::getNavigationBadgeTooltip());
    }

    public function test_governance_pages_list_renders_both_records(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        GovernanceContent::factory()->create(['page' => GovernanceContentPage::CodeOfConduct]);
        GovernanceContent::factory()->create(['page' => GovernanceContentPage::Compliance]);

        // Rendering the table paginates the query. A scope named
        // forPage would shadow the query builder's pagination method
        // and fatal here, so this test pins the scope name.
        Livewire::test(ListGovernanceContents::class)
            ->assertOk()
            ->assertSee('Code of Conduct')
            ->assertSee('Compliance');
    }

    /**
     * A published document with an attached file, so the public page
     * renders a real download link for it.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function documentWithFile(array $overrides = []): InvestorDocument
    {
        $media = Media::factory()->document()->create();

        Storage::disk('local')->put($media->path, 'fake pdf content');

        return InvestorDocument::factory()->published()->create(array_merge([
            'media_id' => $media->getKey(),
        ], $overrides));
    }
}
