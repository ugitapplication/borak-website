<?php

namespace Tests\Feature\Investors;

use App\Filament\Resources\GovernanceContents\Schemas\GovernanceContentForm;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\InvestorDocuments\Pages\ViewInvestorDocument;
use App\Filament\Resources\InvestorDocuments\Schemas\InvestorDocumentForm;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Fix 2: the file attached to an investor document must be visible in
 * the admin — in the list, in the picker and on the view page — instead
 * of showing only the document title.
 */
class InvestorDocumentFileVisibilityTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_file_column_shows_filename_extension_size_and_upload_date(): void
    {
        $media = $this->documentMedia();
        $document = InvestorDocument::factory()->create([
            'title' => 'Annual Report 2023-24',
            'media_id' => $media->getKey(),
            'fiscal_year_start' => 2024,
        ]);
        InvestorDocument::factory()->create([
            'title' => 'Document without a file',
            'media_id' => null,
            'fiscal_year_start' => 2024,
        ]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(ListInvestorDocuments::class)
            ->assertOk()
            ->assertTableColumnExists('file')
            ->assertSee('Annual Report 2024.pdf')
            ->assertSee('PDF')
            ->assertSee('120.6 KB')
            ->assertSee('10 Nov 2026')
            ->assertSee('— No file');

        $this->assertSame($media->getKey(), $document->fresh()->media_id);
    }

    public function test_file_picker_option_label_shows_file_metadata(): void
    {
        $media = $this->documentMedia();

        $this->assertSame(
            'Annual Report 2024 · PDF · 120.6 KB · 10 Nov 2026',
            InvestorDocumentForm::fileOptionLabel($media),
        );
    }

    public function test_infolist_shows_full_file_details(): void
    {
        $media = $this->documentMedia();
        $document = InvestorDocument::factory()->create([
            'title' => 'Annual Report 2023-24',
            'media_id' => $media->getKey(),
            'fiscal_year_start' => 2024,
        ]);
        $bare = InvestorDocument::factory()->create([
            'title' => 'Document without a file',
            'media_id' => null,
            'fiscal_year_start' => 2024,
        ]);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(ViewInvestorDocument::class, ['record' => $document->getKey()])
            ->assertOk()
            ->assertSee('Annual Report 2024.pdf')
            ->assertSee('PDF')
            ->assertSee('120.6 KB');

        Livewire::test(ViewInvestorDocument::class, ['record' => $bare->getKey()])
            ->assertOk()
            ->assertSee('No file attached');
    }

    public function test_governance_document_picker_label_shows_file_metadata(): void
    {
        $media = $this->documentMedia();
        $document = InvestorDocument::factory()->published()->create([
            'title' => 'Code of Conduct 2024',
            'media_id' => $media->getKey(),
            'fiscal_year_start' => 2024,
        ]);
        $bare = InvestorDocument::factory()->published()->create([
            'title' => 'Document without a file',
            'media_id' => null,
            'fiscal_year_start' => 2024,
        ]);

        $label = GovernanceContentForm::documentOptionLabel($document->fresh());

        $this->assertStringContainsString('Code of Conduct 2024', $label);
        $this->assertStringContainsString('PDF', $label);
        $this->assertStringContainsString('120.6 KB', $label);
        $this->assertStringContainsString('10 Nov 2026', $label);

        $this->assertStringContainsString(
            'No file attached',
            GovernanceContentForm::documentOptionLabel($bare->fresh()),
        );
    }

    private function documentMedia(): Media
    {
        return Media::factory()->document()->create([
            'title' => 'Annual Report 2024',
            'original_name' => 'Annual Report 2024.pdf',
            'extension' => 'pdf',
            'size' => 123456,
            'created_at' => Carbon::parse('2026-11-10 09:00:00'),
            'updated_at' => Carbon::parse('2026-11-10 09:00:00'),
        ]);
    }
}
