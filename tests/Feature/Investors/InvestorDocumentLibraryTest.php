<?php

namespace Tests\Feature\Investors;

use App\Enums\InvestorDocumentCategory;
use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Template A document library: financials, annual reports, disclosures
 * and IPO documents group by fiscal year (most-recent-first, with a
 * count per year), each year split into its periods in published order.
 * A row names its file — title link, published date, format + human
 * file size, and a download action carrying the file's own name.
 */
class InvestorDocumentLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_financials_groups_documents_by_year_most_recent_first_with_counts(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q3 2023 Financial Statements',
            'year' => 2023,
            'period_label' => 'Q3',
            'published_at' => Carbon::parse('2023-11-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q2 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q1 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q1',
            'published_at' => Carbon::parse('2025-03-10'),
        ]);

        $response = $this->get(route('investors.financials'));

        $response->assertOk()
            ->assertSee('doc-library')
            ->assertSeeInOrder(['href="#year-2025"', 'href="#year-2023"'])
            ->assertSee('2 documents')
            ->assertSee('1 document');
    }

    public function test_periods_within_a_year_render_in_published_order(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q1 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q1',
            'published_at' => Carbon::parse('2025-03-10'),
        ]);
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q2 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSeeInOrder(['Q2 2025 Financial Statements', 'Q1 2025 Financial Statements'])
            ->assertSeeInOrder(['>Q2<', '>Q1<']);
    }

    public function test_row_shows_published_date_format_size_and_named_download(): void
    {
        $media = Media::factory()->document()->create([
            'title' => 'Q3 2025 Financial Statements',
            'original_name' => 'borak-q3-2025-financial-statements.pdf',
            'extension' => 'pdf',
            'size' => 213760,
        ]);

        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q3 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q3',
            'media_id' => $media->getKey(),
            'published_at' => Carbon::parse('2025-11-20'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Q3 2025 Financial Statements')
            ->assertSee('20 Nov 2025')
            ->assertSee('PDF')
            ->assertSee($media->formattedSize())
            ->assertSee('borak-q3-2025-financial-statements.pdf')
            ->assertDontSee('Download PDF');
    }

    public function test_mobile_year_selector_is_present(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::AnnualReport,
            'title' => 'Annual Report 2024-25',
            'year' => 2025,
            'period_label' => 'Annual',
            'published_at' => Carbon::parse('2025-09-30'),
        ]);

        $this->get(route('investors.annual-reports'))
            ->assertOk()
            ->assertSee('doc-library__mobile-nav', false)
            ->assertSee('doc-library__years', false)
            ->assertSee('href="#year-2025"', false);
    }

    public function test_undated_documents_group_last_without_a_year(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q2 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Legacy Financial Statements',
            'year' => null,
            'period_label' => 'Q1',
            'published_at' => Carbon::parse('2025-02-01'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Undated')
            ->assertSee('Legacy Financial Statements')
            ->assertSeeInOrder(['href="#year-2025"', 'href="#year-undated"']);
    }

    public function test_drafts_never_appear_in_groups_or_counts(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q2 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Draft Financial Statements Nobody Sees',
            'year' => 2025,
            'period_label' => 'Q3',
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('1 document')
            ->assertDontSee('Draft Financial Statements Nobody Sees')
            ->assertDontSee('>Q3<');
    }

    public function test_empty_library_keeps_the_honest_empty_state(): void
    {
        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Financial statements are not published yet')
            ->assertDontSee('doc-library');
    }

    public function test_agm_stays_a_flat_list_without_the_library(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Agm,
            'title' => 'AGM Notice 2025',
            'year' => 2025,
            'period_label' => 'Notice',
            'published_at' => Carbon::parse('2025-06-01'),
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('AGM Notice 2025')
            ->assertDontSee('doc-library');
    }

    public function test_library_hero_uses_a_featured_projects_cover_when_one_exists(): void
    {
        $cover = Media::factory()->public()->create([
            'category' => Media::CATEGORY_IMAGE,
            'extension' => 'jpg',
        ]);
        $project = Project::factory()->published()->create(['is_featured' => true]);

        MediaReference::create([
            'media_id' => $cover->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
            'sort_order' => 1,
        ]);

        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Q2 2025 Financial Statements',
            'year' => 2025,
            'period_label' => 'Q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            // The hero image renders its medium variant, whose URL carries
            // the cover media's UUID — not the original file path.
            ->assertSee($cover->uuid, false);
    }

    public function test_ipo_and_disclosures_use_the_library(): void
    {
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Ipo,
            'title' => 'IPO Prospectus Draft',
            'year' => 2025,
            'period_label' => 'Prospectus',
            'published_at' => Carbon::parse('2025-01-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Notice,
            'title' => 'General Notice One',
            'year' => 2025,
            'period_label' => 'Notice',
            'published_at' => Carbon::parse('2025-04-01'),
        ]);

        $this->get(route('investors.ipo'))
            ->assertOk()
            ->assertSee('doc-library')
            ->assertSee('IPO Prospectus Draft');

        $this->get(route('investors.disclosures'))
            ->assertOk()
            ->assertSee('doc-library')
            ->assertSee('General Notice One');
    }
}
