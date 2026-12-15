<?php

namespace Tests\Feature\Governance;

use App\Enums\GovernanceContentPage;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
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

    public function test_list_page_shows_the_create_document_button(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListGovernanceContents::class)
            ->assertOk()
            ->assertSee('Create Document');
    }

    public function test_create_document_form_has_only_type_title_and_file(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListGovernanceContents::class)
            ->mountAction('createDocument')
            ->assertFormFieldExists('type_id')
            ->assertFormFieldExists('title')
            ->assertFormFieldExists('file_upload')
            ->assertFormFieldDoesNotExist('summary')
            ->assertFormFieldDoesNotExist('fiscal_year_start')
            ->assertFormFieldDoesNotExist('period_type')
            ->assertFormFieldDoesNotExist('media_id')
            ->assertFormFieldDoesNotExist('publication_status')
            ->assertFormFieldDoesNotExist('is_gated');
    }

    public function test_content_manager_creates_a_published_code_of_conduct_document(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListGovernanceContents::class)
            ->callAction('createDocument', data: [
                'type_id' => $type->getKey(),
                'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'code-of-conduct-leadership.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
            ])
            ->assertHasNoActionErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->sole();

        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertTrue($document->isPublished());
        $this->assertNotNull($document->media_id);
        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);
        $this->assertNull($document->period_label);
        $this->assertNull($document->year);

        $media = Media::query()->findOrFail($document->media_id);

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
    }

    public function test_content_manager_creates_a_published_compliance_document(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'compliance')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListGovernanceContents::class)
            ->callAction('createDocument', data: [
                'type_id' => $type->getKey(),
                'title' => 'Compliance Certificate on Corporate Governance',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'compliance-certificate.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
            ])
            ->assertHasNoActionErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Compliance Certificate on Corporate Governance')
            ->sole();

        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertSame(InvestorDocumentType::HUB_POLICIES, $document->type->hub);
        $this->assertTrue($document->isPublished());
        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);

        GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::Compliance,
            'statement' => '<p>We comply with the BSEC code.</p>',
        ]);

        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('Compliance Certificate on Corporate Governance');
    }

    public function test_editor_creates_a_draft_that_waits_for_approval(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        Livewire::test(ListGovernanceContents::class)
            ->callAction('createDocument', data: [
                'type_id' => $type->getKey(),
                'title' => 'Code of Conduct For - Employees',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'code-of-conduct-employees.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
            ])
            ->assertHasNoActionErrors();

        $document = InvestorDocument::query()
            ->where('title', 'Code of Conduct For - Employees')
            ->sole();

        $this->assertTrue($document->isDraft());
        $this->assertFalse($document->isApproved());

        GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>We do business with integrity.</p>',
        ]);

        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertDontSee('Code of Conduct For - Employees');
    }

    public function test_public_code_of_conduct_page_lists_both_documents_without_duplicating_the_picked_one(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $leadership = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Chairperson, Board Members, MD or CEO',
            'type_id' => $type->getKey(),
        ]);
        $employees = $this->publishedDocumentWithFile([
            'title' => 'Code of Conduct For - Employees',
            'type_id' => $type->getKey(),
        ]);

        GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>We do business with integrity.</p>',
            'document_id' => $leadership->getKey(),
        ]);

        $response = $this->get(route('governance.code-of-conduct'));

        $response->assertOk()
            ->assertSee('Code of Conduct For - Chairperson, Board Members, MD or CEO')
            ->assertSee('Code of Conduct For - Employees');

        $this->assertSame(1, substr_count($response->getContent(), 'Code of Conduct For - Chairperson, Board Members, MD or CEO'));
        $this->assertSame(1, substr_count($response->getContent(), 'Code of Conduct For - Employees'));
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
