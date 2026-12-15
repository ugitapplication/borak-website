<?php

namespace Tests\Feature\Governance;

use App\Enums\PublicationStatus;
use App\Enums\RedirectStatusCode;
use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\Redirect;
use App\Support\Roles;
use Database\Seeders\InvestorDocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class GovernanceDocumentCreateTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');

        $this->seedAccessControl();
        $this->seed(InvestorDocumentTypeSeeder::class);
    }

    public function test_documents_list_shows_a_single_standard_create_button(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->assertOk()
            ->assertSee('New document')
            ->assertDontSee('Create Document');
    }

    public function test_content_manager_creates_and_publishes_a_code_of_conduct_document_with_a_description(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
                'type_id' => $type->getKey(),
                'description' => '<p>We do business with integrity.</p>',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'code-of-conduct-leadership.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->sole();

        // Saving never publishes: the document starts as a draft.
        $this->assertTrue($document->isDraft());
        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertSame('<p>We do business with integrity.</p>', $document->description);
        $this->assertSame('code-of-conduct-for-chairperson-board-members-md-or-ceo', $document->slug);
        $this->assertNotNull($document->media_id);
        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);
        $this->assertNull($document->period_label);
        $this->assertNull($document->year);

        $media = Media::query()->findOrFail($document->media_id);

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->callAction('publish')
            ->assertHasNoErrors();

        $this->assertTrue($document->fresh()->isPublished());
    }

    public function test_content_manager_creates_and_publishes_a_compliance_document(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'compliance')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Compliance Certificate on Corporate Governance',
                'type_id' => $type->getKey(),
                'description' => '<p>Certified compliant with the BSEC code.</p>',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'compliance-certificate.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Compliance Certificate on Corporate Governance')
            ->sole();

        $this->assertTrue($document->isDraft());
        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertSame(InvestorDocumentType::HUB_POLICIES, $document->type->hub);
        $this->assertSame('<p>Certified compliant with the BSEC code.</p>', $document->description);
        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->callAction('publish')
            ->assertHasNoErrors();

        $this->get($document->fresh()->governanceUrl())
            ->assertOk()
            ->assertSee('Compliance Certificate on Corporate Governance')
            ->assertSee('Certified compliant with the BSEC code.');
    }

    public function test_editor_creates_a_draft_that_waits_for_approval(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Code of Conduct For - Employees',
                'type_id' => $type->getKey(),
                'description' => '<p>The code for every employee.</p>',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'code-of-conduct-employees.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Code of Conduct For - Employees')
            ->sole();

        $this->assertTrue($document->isDraft());
        $this->assertFalse($document->isApproved());
        $this->assertSame('<p>The code for every employee.</p>', $document->description);

        $this->get($document->governanceUrl())->assertNotFound();
        $this->get(route('governance.index'))->assertDontSee('Code of Conduct For - Employees');
    }

    public function test_dedicated_code_of_conduct_page_renders_title_description_and_file(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $document = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
            'type_id' => $type->getKey(),
            'description' => '<p>We do business with integrity.</p><ul><li>Act in the company’s best interests.</li></ul>',
        ]);

        $this->get($document->governanceUrl())
            ->assertOk()
            ->assertSee('Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->assertSee('We do business with integrity.')
            ->assertSee('Act in the company’s best interests.')
            ->assertSee('Preview')
            ->assertSee('Download');
    }

    public function test_dedicated_page_404s_for_a_draft_document(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $document = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Employees',
            'type_id' => $type->getKey(),
            'publication_status' => PublicationStatus::Draft,
            'published_at' => null,
        ]);

        $this->get($document->governanceUrl())->assertNotFound();
    }

    public function test_dedicated_page_404s_when_the_section_does_not_match_the_documents_hub(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $document = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Employees',
            'type_id' => $type->getKey(),
        ]);

        $this->get('/governance/compliance/'.$document->slug)->assertNotFound();
    }

    public function test_dedicated_page_404s_for_a_non_governance_document(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        $document = $this->publishedDocumentWithFile([
            'title' => 'Annual Report 2025',
            'type_id' => $type->getKey(),
        ]);

        $this->get('/governance/code-of-conduct/'.$document->slug)->assertNotFound();
    }

    public function test_hub_shows_only_the_groups_with_published_documents(): void
    {
        $codeOfConduct = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);
        $compliance = $this->publishedDocumentWithFile([
            'title' => 'Compliance Certificate on Corporate Governance',
            'type_id' => InvestorDocumentType::query()->where('slug', 'compliance')->firstOrFail()->getKey(),
        ]);

        $response = $this->get(route('governance.index'))
            ->assertOk()
            ->assertDontSee('Board Committees')
            ->assertDontSee('href="#board-committees"', false)
            ->assertSee('Code of Conduct')
            ->assertSee('Corporate Governance')
            ->assertSee('href="#code-of-conduct"', false)
            ->assertSee('href="#corporate-governance"', false)
            ->assertSee('Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->assertSee('Compliance Certificate on Corporate Governance')
            ->assertSee($codeOfConduct->governanceUrl())
            ->assertSee($compliance->governanceUrl());

        $this->assertSame(1, substr_count((string) $response->getContent(), 'Code of Conduct For - Chairperson, Board Members, MD or CEO'));
        $this->assertSame(1, substr_count((string) $response->getContent(), 'Compliance Certificate on Corporate Governance'));
    }

    public function test_hub_shows_only_the_code_of_conduct_group_when_only_a_code_of_conduct_document_is_published(): void
    {
        $codeOfConduct = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->assertSee($codeOfConduct->governanceUrl())
            ->assertSee('id="code-of-conduct"', false)
            ->assertSee('href="#code-of-conduct"', false)
            ->assertDontSee('id="board-committees"', false)
            ->assertDontSee('id="corporate-governance"', false)
            ->assertDontSee('href="#board-committees"', false)
            ->assertDontSee('href="#corporate-governance"', false)
            ->assertDontSee('Governance content is not published yet');
    }

    public function test_hub_shows_all_three_groups_when_everything_is_published(): void
    {
        Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
        ]);

        $codeOfConduct = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
        ]);
        $compliance = $this->publishedDocumentWithFile([
            'title' => 'Compliance Certificate on Corporate Governance',
            'type_id' => InvestorDocumentType::query()->where('slug', 'compliance')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Board Committees')
            ->assertSee('Code of Conduct')
            ->assertSee('Corporate Governance')
            ->assertSee('href="#board-committees"', false)
            ->assertSee('href="#code-of-conduct"', false)
            ->assertSee('href="#corporate-governance"', false)
            ->assertSee('Audit Committee')
            ->assertSee('Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->assertSee('Compliance Certificate on Corporate Governance')
            ->assertSee($codeOfConduct->governanceUrl())
            ->assertSee($compliance->governanceUrl())
            ->assertDontSee('Governance content is not published yet');
    }

    public function test_retired_index_urls_redirect_to_the_governance_hub(): void
    {
        foreach (['/governance/code-of-conduct', '/governance/compliance', '/governance/policies'] as $source) {
            Redirect::query()->create([
                'source_path' => $source,
                'target_url' => '/governance',
                'status_code' => RedirectStatusCode::PermanentlyMoved,
                'is_active' => true,
            ]);
        }

        foreach (['/governance/code-of-conduct', '/governance/compliance', '/governance/policies'] as $source) {
            $this->get($source)->assertRedirect('/governance', 301);
        }
    }

    private function publishedDocumentWithFile(array $overrides = []): InvestorDocument
    {
        $media = Media::factory()->document()->create();

        Storage::disk('local')->put($media->path, 'fake pdf content');

        return InvestorDocument::factory()->published()->create(array_merge([
            'media_id' => $media->getKey(),
        ], $overrides));
    }
}
