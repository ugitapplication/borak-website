<?php

namespace Tests\Feature\Investors;

use App\Filament\Resources\InvestorDocuments\Pages\CreateInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class InvestorDocumentFormTest extends TestCase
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
    }

    public function test_quarter_selector_is_visible_only_for_quarterly_types(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $annualReport = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $financials->getKey()])
            ->assertFormFieldVisible('period_type')
            ->assertSee('Quarter');

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $annualReport->getKey()])
            ->assertFormFieldHidden('period_type')
            ->assertSee('Period: Annual');
    }

    public function test_fiscal_year_preview_shows_the_range_live(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['fiscal_year_start' => 2025])
            ->assertSee('2025–2026');
    }

    public function test_inline_new_type_creation_adds_and_selects_the_type(): void
    {
        // Inline type creation needs the type CREATE permission, which
        // only the Administrator holds (Content Managers get VIEW only,
        // mirroring Committee Types) — so this test acts as one.
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Sustainability Report 2025',
                'fiscal_year_start' => 2025,
                'publication_status' => 'draft',
            ])
            ->callFormComponentAction('type_id', 'createOption', [
                'name' => 'Sustainability report',
                'slug' => 'sustainability-report',
                'scope' => InvestorDocumentType::SCOPE_INVESTORS,
                'hub' => InvestorDocumentType::HUB_DISCLOSURES,
            ])
            ->assertHasNoFormComponentActionErrors()
            ->call('create')
            ->assertHasNoFormErrors();

        $type = InvestorDocumentType::query()->where('slug', 'sustainability-report')->sole();

        $this->assertSame('Sustainability report', $type->name);

        $document = InvestorDocument::query()->where('title', 'Sustainability Report 2025')->sole();

        $this->assertSame($type->getKey(), $document->type_id);
        $this->assertNull($document->period_type);
    }

    public function test_pdf_upload_in_the_form_attaches_the_file(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Q1 2026 Financial Statements',
                'type_id' => $financials->getKey(),
                'fiscal_year_start' => 2026,
                'period_type' => 'q1',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'q1-2026-financial-statements.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Q1 2026 Financial Statements')->sole();

        $this->assertNotNull($document->media_id);

        $media = Media::query()->findOrFail($document->media_id);

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame('q1-2026-financial-statements.pdf', $media->original_name);
        $this->assertSame('Q1', $document->periodLine());
    }

    public function test_edit_page_no_longer_shows_the_saved_state_panel(): void
    {
        $document = InvestorDocument::factory()->draft()->create();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        // Publication state lives in one place now — the Publication
        // section (status select + checklist) with the actions in the
        // header. The duplicated "Saved state" panel is gone.
        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->assertOk()
            ->assertDontSee('Saved state')
            ->assertSee('Ready to publish');
    }

    public function test_edit_page_shows_the_timing_for_a_published_document(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'published_at' => Carbon::create(2026, 12, 10, 6, 0, 0, 'UTC'),
        ]);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->assertOk()
            ->assertSee('Published 10 Dec 2026, 12:00 (Dhaka)');
    }

    public function test_period_column_is_visible_by_default_in_the_list(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(ListInvestorDocuments::class)
            ->assertOk()
            ->assertTableColumnVisible('period_type');
    }

    public function test_fiscal_year_defaults_to_the_current_fiscal_year(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        // December is in the second half of the year: FY 2026–27.
        Carbon::setTestNow('2026-12-10 12:00:00');

        try {
            Livewire::test(CreateInvestorDocument::class)
                ->assertFormSet(['fiscal_year_start' => 2026]);

            Livewire::test(CreateInvestorDocument::class)
                ->fillForm([
                    'title' => 'Q1 2026 Financial Statements',
                    'type_id' => $financials->getKey(),
                    'period_type' => 'q1',
                    'publication_status' => 'draft',
                ])
                ->call('create')
                ->assertHasNoFormErrors();

            $this->assertSame(2026, InvestorDocument::query()->where('title', 'Q1 2026 Financial Statements')->sole()->fiscal_year_start);

            // June is still the previous fiscal year: FY 2025–26.
            Carbon::setTestNow('2026-06-15 12:00:00');

            Livewire::test(CreateInvestorDocument::class)
                ->assertFormSet(['fiscal_year_start' => 2025]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_meeting_fields_are_visible_only_for_agm_types(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $agm->getKey()])
            ->assertFormFieldVisible('meeting_no')
            ->assertFormFieldVisible('meeting_date')
            ->assertFormFieldVisible('notice_media_id')
            ->assertFormFieldVisible('login_process_url');

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $financials->getKey()])
            ->assertFormFieldHidden('meeting_no')
            ->assertFormFieldHidden('meeting_date')
            ->assertFormFieldHidden('notice_media_id')
            ->assertFormFieldHidden('login_process_url');
    }

    public function test_meeting_fields_save_on_an_agm_document(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => '25th Annual General Meeting',
                'type_id' => $agm->getKey(),
                'meeting_no' => '25th AGM',
                'meeting_date' => '2026-12-22',
                'login_process_url' => 'https://example.com/agm-login',
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', '25th Annual General Meeting')->sole();

        $this->assertSame('25th AGM', $document->meeting_no);
        $this->assertSame('2026-12-22', $document->meeting_date->format('Y-m-d'));
        $this->assertSame('https://example.com/agm-login', $document->login_process_url);
    }

    public function test_meeting_fields_are_required_for_agm_documents(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => '25th Annual General Meeting',
                'type_id' => $agm->getKey(),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasFormErrors(['meeting_no', 'meeting_date']);
    }

    public function test_meeting_fields_clear_when_the_type_changes_away_from_agm(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $document = InvestorDocument::factory()->draft()->create([
            'type_id' => $agm->getKey(),
            'title' => '25th Annual General Meeting',
            'meeting_no' => '25th AGM',
            'meeting_date' => '2026-12-22',
            'login_process_url' => 'https://example.com/agm-login',
        ]);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['type_id' => $financials->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $document->refresh();

        $this->assertNull($document->meeting_no);
        $this->assertNull($document->meeting_date);
        $this->assertNull($document->login_process_url);
    }

    public function test_governance_types_hide_the_investor_fields(): void
    {
        $codeOfConduct = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $both = InvestorDocumentType::factory()->create([
            'name' => 'Shared policy',
            'slug' => 'shared-policy',
            'scope' => InvestorDocumentType::SCOPE_BOTH,
            'hub' => InvestorDocumentType::HUB_POLICIES,
        ]);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $codeOfConduct->getKey()])
            ->assertFormFieldHidden('fiscal_year_start')
            ->assertFormFieldHidden('document_date')
            ->assertFormFieldHidden('summary')
            ->assertFormFieldHidden('is_gated')
            ->assertFormFieldVisible('title')
            ->assertFormFieldVisible('description')
            ->assertFormFieldVisible('file_upload')
            ->assertDontSee('Fiscal year set');

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $financials->getKey()])
            ->assertFormFieldVisible('fiscal_year_start')
            ->assertFormFieldVisible('document_date')
            ->assertFormFieldVisible('summary')
            ->assertFormFieldVisible('is_gated')
            ->assertSee('Fiscal year set');

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm(['type_id' => $both->getKey()])
            ->assertFormFieldVisible('fiscal_year_start')
            ->assertFormFieldVisible('document_date')
            ->assertFormFieldVisible('summary');
    }

    public function test_governance_documents_save_without_the_investor_fields(): void
    {
        $codeOfConduct = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => 'Code of Conduct For - Employees',
                'type_id' => $codeOfConduct->getKey(),
                'fiscal_year_start' => 2026,
                'document_date' => '2026-12-15',
                'summary' => 'A summary that does not belong here.',
                'description' => '<p>We do business with integrity.</p>',
                'file_upload' => UploadedFile::fake()->createWithContent(
                    'code-of-conduct-employees.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', 'Code of Conduct For - Employees')->sole();

        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);
        $this->assertNull($document->document_date);
        $this->assertNull($document->summary);
        $this->assertSame('<p>We do business with integrity.</p>', $document->description);
        $this->assertNotNull($document->media_id);
    }

    public function test_investor_fields_clear_when_the_type_changes_to_governance(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $codeOfConduct = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $document = InvestorDocument::factory()->draft()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q1 2026 Financial Statements',
            'fiscal_year_start' => 2026,
            'period_type' => 'q1',
            'document_date' => '2026-12-15',
            'summary' => 'Quarterly results.',
        ]);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getKey()])
            ->fillForm(['type_id' => $codeOfConduct->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $document->refresh();

        $this->assertNull($document->fiscal_year_start);
        $this->assertNull($document->period_type);
        $this->assertNull($document->document_date);
        $this->assertNull($document->summary);
    }

    public function test_governance_documents_without_a_fiscal_year_do_not_need_attention(): void
    {
        $codeOfConduct = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();
        $file = Media::factory()->document()->create();

        $governanceWithFile = InvestorDocument::factory()->draft()->create([
            'type_id' => $codeOfConduct->getKey(),
            'fiscal_year_start' => null,
            'media_id' => $file->getKey(),
        ]);
        $governanceWithoutFile = InvestorDocument::factory()->draft()->create([
            'type_id' => $codeOfConduct->getKey(),
            'fiscal_year_start' => null,
            'media_id' => null,
        ]);
        $investorWithoutYear = InvestorDocument::factory()->draft()->create([
            'type_id' => $financials->getKey(),
            'fiscal_year_start' => null,
            'media_id' => $file->getKey(),
        ]);

        $needingAttention = InvestorDocument::query()->needsAttention()->pluck('id')->all();

        $this->assertNotContains($governanceWithFile->getKey(), $needingAttention);
        $this->assertContains($governanceWithoutFile->getKey(), $needingAttention);
        $this->assertContains($investorWithoutYear->getKey(), $needingAttention);
    }

    public function test_notice_upload_in_the_form_attaches_the_notice_file(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateInvestorDocument::class)
            ->fillForm([
                'title' => '25th Annual General Meeting',
                'type_id' => $agm->getKey(),
                'meeting_no' => '25th AGM',
                'meeting_date' => '2026-12-22',
                'notice_upload' => UploadedFile::fake()->createWithContent(
                    'notice-25th-agm.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = InvestorDocument::query()->where('title', '25th Annual General Meeting')->sole();

        $this->assertNotNull($document->notice_media_id);

        $media = Media::query()->findOrFail($document->notice_media_id);

        $this->assertSame(Media::CATEGORY_DOCUMENT, $media->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame('notice-25th-agm.pdf', $media->original_name);
    }
}
