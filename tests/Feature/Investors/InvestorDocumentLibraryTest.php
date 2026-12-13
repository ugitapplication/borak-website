<?php

namespace Tests\Feature\Investors;

use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Template A document library: financials, annual reports, disclosures
 * and IPO documents group by fiscal-year range (most-recent-first, with
 * a count per year); inside a year they run in published order. A row
 * carries its type badge and period line, the published date, format +
 * human file size, and Preview + Download actions.
 */
class InvestorDocumentLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_financials_groups_documents_by_fiscal_year_range_most_recent_first_with_counts(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q3 2023 Financial Statements',
            'fiscal_year_start' => 2023,
            'period_type' => 'q3',
            'published_at' => Carbon::parse('2023-11-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q1 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q1',
            'published_at' => Carbon::parse('2025-03-10'),
        ]);

        $response = $this->get(route('investors.financials'));

        $response->assertOk()
            ->assertSee('doc-library')
            ->assertSeeInOrder(['href="#year-2025-2026"', 'href="#year-2023-2024"'])
            ->assertSee('2025–2026')
            ->assertSee('2023–2024')
            ->assertSee('2 documents')
            ->assertSee('1 document');
    }

    public function test_documents_within_a_year_render_in_published_order(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q1 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q1',
            'published_at' => Carbon::parse('2025-03-10'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSeeInOrder(['Q2 2025 Financial Statements', 'Q1 2025 Financial Statements'])
            ->assertSeeInOrder(['<span class="document-row__period">Q2</span>', '<span class="document-row__period">Q1</span>'], false)
            ->assertDontSee('FY 2025–26');
    }

    public function test_row_shows_type_badge_period_published_date_format_size_and_preview_and_download(): void
    {
        $media = Media::factory()->document()->create([
            'title' => 'Q3 2025 Financial Statements',
            'original_name' => 'borak-q3-2025-financial-statements.pdf',
            'extension' => 'pdf',
            'size' => 213760,
        ]);

        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        $document = InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q3 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q3',
            'summary' => 'One sentence about this statement.',
            'media_id' => $media->getKey(),
            'published_at' => Carbon::parse('2025-11-20'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Q3 2025 Financial Statements')
            ->assertSee('Audited financial statements')
            ->assertSee('<span class="document-row__period">Q3</span>', false)
            ->assertDontSee('FY 2025–26')
            ->assertDontSee('One sentence about this statement.')
            ->assertSee('20 Nov 2025')
            ->assertSee('PDF')
            ->assertSee($media->formattedSize())
            ->assertSee('borak-q3-2025-financial-statements.pdf')
            ->assertSee('Preview')
            ->assertSee(route('investors.documents.preview', $document), false)
            ->assertSee(route('investors.documents.download', $document), false)
            ->assertDontSee('Download PDF');
    }

    public function test_mobile_year_selector_is_present(): void
    {
        $annualReport = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $annualReport->getKey(),
            'title' => 'Annual Report 2024-25',
            'fiscal_year_start' => 2024,
            'period_type' => 'annual',
            'published_at' => Carbon::parse('2025-09-30'),
        ]);

        $this->get(route('investors.annual-reports'))
            ->assertOk()
            ->assertSee('doc-library__mobile-nav', false)
            ->assertSee('doc-library__years', false)
            ->assertSee('href="#year-2024-2025"', false);
    }

    public function test_undated_documents_group_last_without_a_fiscal_year(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Legacy Financial Statements',
            'fiscal_year_start' => null,
            'period_type' => 'q1',
            'published_at' => Carbon::parse('2025-02-01'),
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Undated')
            ->assertSee('Legacy Financial Statements')
            ->assertSeeInOrder(['href="#year-2025-2026"', 'href="#year-undated"']);
    }

    public function test_drafts_never_appear_in_groups_or_counts(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Draft Financial Statements Nobody Sees',
            'fiscal_year_start' => 2025,
            'period_type' => 'q3',
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('1 document')
            ->assertDontSee('Draft Financial Statements Nobody Sees')
            ->assertDontSee('<span class="document-row__period">Q3</span>', false);
    }

    public function test_empty_library_keeps_the_honest_empty_state(): void
    {
        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Financial statements are not published yet')
            ->assertDontSee('doc-library');
    }

    public function test_agm_renders_a_meeting_table_not_a_file_list(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();
        $notice = Media::factory()->document()->state([
            'visibility' => Media::VISIBILITY_PUBLIC,
        ])->create();

        $latest = InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => '25th Annual General Meeting',
            'meeting_no' => '25th AGM',
            'meeting_date' => '2026-12-22',
            'notice_media_id' => $notice->getKey(),
            'login_process_url' => 'https://example.com/agm-login',
            'published_at' => Carbon::parse('2026-12-10'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => '24th Annual General Meeting',
            'meeting_no' => '24th AGM',
            'meeting_date' => '2025-12-24',
            'published_at' => Carbon::parse('2025-12-20'),
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('meeting-table')
            ->assertSeeInOrder(['25th AGM', '24th AGM'])
            ->assertSee('22 Dec 2026')
            ->assertSee('24 Dec 2025')
            ->assertSee($notice->original_name)
            ->assertSee($latest->noticePreviewUrl())
            ->assertSee('Log In Process')
            ->assertSee('Login AGM')
            ->assertDontSee('doc-library')
            ->assertDontSee('document-list');
    }

    public function test_agm_document_name_opens_the_preview_not_a_download(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();

        $meeting = InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => '25th Annual General Meeting',
            'meeting_no' => '25th AGM',
            'meeting_date' => '2026-12-22',
            'published_at' => Carbon::parse('2026-12-10'),
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee($meeting->fresh()->file->original_name)
            ->assertSee($meeting->previewUrl(), false)
            ->assertDontSee($meeting->downloadUrl(), false)
            ->assertDontSee('>Preview<', false);
    }

    public function test_agm_hides_the_login_column_when_no_meeting_has_a_login_link(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => '25th Annual General Meeting',
            'meeting_no' => '25th AGM',
            'meeting_date' => '2026-12-22',
            'published_at' => Carbon::parse('2026-12-10'),
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('25th AGM')
            ->assertDontSee('Log In Process')
            ->assertDontSee('Login AGM');
    }

    public function test_agm_empty_state_when_no_meetings_are_published(): void
    {
        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('No meetings are published yet')
            ->assertDontSee('meeting-table');
    }

    public function test_agm_meeting_without_a_notice_or_login_renders_dashes_not_dead_links(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();

        $meeting = InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => '25th Annual General Meeting',
            'meeting_no' => '25th AGM',
            'meeting_date' => '2026-12-22',
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('25th AGM')
            ->assertDontSee($meeting->noticeDownloadUrl())
            ->assertDontSee('Login AGM');
    }

    public function test_agm_meeting_without_meeting_facts_falls_back_to_title_and_document_date(): void
    {
        $agm = InvestorDocumentType::query()->where('slug', 'agm')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $agm->getKey(),
            'title' => 'AGM Notice 2025',
            'document_date' => '2025-06-01',
            'published_at' => Carbon::parse('2025-06-15'),
        ]);

        $this->get(route('investors.agm'))
            ->assertOk()
            ->assertSee('AGM Notice 2025')
            ->assertSee('01 Jun 2025');
    }

    public function test_library_hero_uses_a_featured_projects_cover_when_one_exists(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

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
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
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
        $ipo = InvestorDocumentType::query()->where('slug', 'ipo')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $ipo->getKey(),
            'title' => 'IPO Prospectus Draft',
            'fiscal_year_start' => 2025,
            'period_type' => null,
            'published_at' => Carbon::parse('2025-01-15'),
        ]);
        $notice = InvestorDocumentType::query()->where('slug', 'notice')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $notice->getKey(),
            'title' => 'General Notice One',
            'fiscal_year_start' => 2025,
            'period_type' => null,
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

    public function test_library_search_filters_by_title(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q1 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q1',
            'published_at' => Carbon::parse('2025-03-10'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Q2 2025 Financial Statements',
            'fiscal_year_start' => 2025,
            'period_type' => 'q2',
            'published_at' => Carbon::parse('2025-08-15'),
        ]);

        $this->get(route('investors.financials', ['q' => 'Q1']))
            ->assertOk()
            ->assertSee('Q1 2025 Financial Statements')
            ->assertDontSee('Q2 2025 Financial Statements')
            ->assertSee('1 document')
            ->assertDontSee('2 documents');
    }

    public function test_library_search_with_no_match_shows_the_clear_filters_state(): void
    {
        $this->get(route('investors.financials', ['q' => 'nothing matches this']))
            ->assertOk()
            ->assertSee('No documents match your filters')
            ->assertSee('Clear search and filters');
    }

    public function test_library_type_filter_limits_to_one_type(): void
    {
        $disclosure = InvestorDocumentType::query()->where('slug', 'disclosure')->firstOrFail();
        $notice = InvestorDocumentType::query()->where('slug', 'notice')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $disclosure->getKey(),
            'title' => 'Price Sensitive Information Disclosure',
            'fiscal_year_start' => 2025,
            'period_type' => null,
            'published_at' => Carbon::parse('2025-05-10'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $notice->getKey(),
            'title' => 'General Notice One',
            'fiscal_year_start' => 2025,
            'period_type' => null,
            'published_at' => Carbon::parse('2025-04-01'),
        ]);

        $this->get(route('investors.disclosures', ['type' => 'notice']))
            ->assertOk()
            ->assertSee('General Notice One')
            ->assertDontSee('Price Sensitive Information Disclosure')
            ->assertSee('1 document');
    }

    public function test_library_type_filter_ignores_an_unknown_type(): void
    {
        $disclosure = InvestorDocumentType::query()->where('slug', 'disclosure')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $disclosure->getKey(),
            'title' => 'Price Sensitive Information Disclosure',
            'fiscal_year_start' => 2025,
            'period_type' => null,
            'published_at' => Carbon::parse('2025-05-10'),
        ]);

        $this->get(route('investors.disclosures', ['type' => 'not-a-type']))
            ->assertOk()
            ->assertSee('Price Sensitive Information Disclosure')
            ->assertSee('1 document');
    }

    public function test_price_sensitive_information_type_is_seeded_and_linked_to_its_hub(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'price-sensitive-information')->firstOrFail();

        $this->assertTrue($type->is_active);
        $this->assertSame(InvestorDocumentType::SCOPE_INVESTORS, $type->scope);
        $this->assertSame(InvestorDocumentType::HUB_PRICE_SENSITIVE, $type->hub);
        $this->assertSame('investors.price-sensitive', $type->hubRouteName());
        $this->assertSame('Price Sensitive Information', $type->hubLabel());
    }

    public function test_price_sensitive_hub_groups_documents_by_calendar_year_newest_first(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'price-sensitive-information')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $type->getKey(),
            'title' => 'Price Sensitive Information for the Audited Financial Statements June 30 2025',
            'fiscal_year_start' => null,
            'period_type' => null,
            'published_at' => Carbon::parse('2025-08-15'),
        ]);
        InvestorDocument::factory()->published()->create([
            'type_id' => $type->getKey(),
            'title' => 'Price Sensitive Information for the Audited Financial Statements June 30 2026',
            'fiscal_year_start' => null,
            'period_type' => null,
            'published_at' => Carbon::parse('2026-08-15'),
        ]);

        $this->get(route('investors.price-sensitive'))
            ->assertOk()
            ->assertSee('doc-library')
            ->assertSeeInOrder(['href="#year-2026"', 'href="#year-2025"'])
            ->assertSee('Price Sensitive Information for the Audited Financial Statements June 30 2026')
            ->assertSee('Price Sensitive Information for the Audited Financial Statements June 30 2025')
            ->assertDontSee('2025–2026');
    }

    public function test_price_sensitive_hub_groups_old_document_by_its_own_date_not_the_publish_date(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'price-sensitive-information')->firstOrFail();

        // A 2021 notice uploaded and published today: the year on the
        // document itself is 2021, so it must group under 2021 — never
        // under the year it reached this site.
        InvestorDocument::factory()->published()->create([
            'type_id' => $type->getKey(),
            'title' => 'Price Sensitive Information for the Audited Financial Statements June 30 2021',
            'fiscal_year_start' => null,
            'period_type' => null,
            'document_date' => Carbon::parse('2021-08-15'),
            'published_at' => Carbon::parse('2026-12-12'),
        ]);

        $this->get(route('investors.price-sensitive'))
            ->assertOk()
            ->assertSee('doc-library')
            ->assertSee('href="#year-2021"', false)
            ->assertDontSee('href="#year-2026"', false)
            ->assertSee('Price Sensitive Information for the Audited Financial Statements June 30 2021')
            ->assertSee('15 Aug 2021')
            ->assertDontSee('12 Dec 2026');
    }

    public function test_price_sensitive_hub_falls_back_to_the_publish_date_without_a_document_date(): void
    {
        $type = InvestorDocumentType::query()->where('slug', 'price-sensitive-information')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $type->getKey(),
            'title' => 'Price Sensitive Information for the Audited Financial Statements June 30 2025',
            'fiscal_year_start' => null,
            'period_type' => null,
            'document_date' => null,
            'published_at' => Carbon::parse('2025-08-15'),
        ]);

        $this->get(route('investors.price-sensitive'))
            ->assertOk()
            ->assertSee('doc-library')
            ->assertSee('href="#year-2025"', false)
            ->assertSee('15 Aug 2025');
    }

    public function test_price_sensitive_hub_keeps_the_honest_empty_state(): void
    {
        $this->get(route('investors.price-sensitive'))
            ->assertOk()
            ->assertSee('Price sensitive information is not published yet')
            ->assertSee('once BORAK is listed')
            ->assertDontSee('doc-library');
    }
}
