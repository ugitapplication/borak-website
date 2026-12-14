<?php

namespace Tests\Feature\Investors;

use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestorHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_investors_hub_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('investors.index'))
            ->assertOk()
            ->assertSee('Investor Relations')
            ->assertSee('No investor documents are published yet')
            ->assertDontSee('0 documents published')
            ->assertDontSee('IPO application/preparation is in progress.')
            ->assertDontSee('IPO status');
    }

    public function test_hub_hides_categories_with_no_published_documents(): void
    {
        $annualReport = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $annualReport->getKey(),
            'title' => 'Annual Report 2025-26',
        ]);

        $this->get(route('investors.index'))
            ->assertOk()
            ->assertSee('Annual Reports')
            ->assertSee('1 document published')
            ->assertDontSee('0 documents published')
            ->assertDontSee('<h3 class="inv-category__title">Financial Results</h3>', false)
            ->assertDontSee('<h3 class="inv-category__title">Dividends</h3>', false);
    }

    public function test_hub_shows_an_empty_state_when_no_documents_are_published(): void
    {
        $this->get(route('investors.index'))
            ->assertOk()
            ->assertSee('No investor documents are published yet')
            ->assertDontSee('0 documents published')
            ->assertDontSee('inv-category__title', false);
    }

    public function test_hub_shows_the_ipo_card_when_an_ipo_document_is_published(): void
    {
        $ipo = InvestorDocumentType::query()->where('slug', 'ipo')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $ipo->getKey(),
            'title' => 'Red-Herring Prospectus',
        ]);

        $this->get(route('investors.index'))
            ->assertOk()
            ->assertSee('<h3 class="inv-category__title">IPO</h3>', false)
            ->assertSee('1 document published')
            ->assertSee(route('investors.ipo'));
    }

    public function test_hub_hides_the_ipo_card_when_no_ipo_document_is_published(): void
    {
        $annualReport = InvestorDocumentType::query()->where('slug', 'annual-report')->firstOrFail();

        InvestorDocument::factory()->published()->create([
            'type_id' => $annualReport->getKey(),
            'title' => 'Annual Report 2025-26',
        ]);

        $this->get(route('investors.index'))
            ->assertOk()
            ->assertSee('Annual Reports')
            ->assertDontSee('<h3 class="inv-category__title">IPO</h3>', false);
    }

    public function test_every_investor_category_page_returns_200(): void
    {
        foreach ([
            'investors.financials',
            'investors.annual-reports',
            'investors.agm',
            'investors.dividends',
            'investors.shareholding',
            'investors.ipo',
            'investors.disclosures',
            'investors.price-sensitive',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_dividends_page_states_honestly_that_history_is_not_published_yet(): void
    {
        $this->get(route('investors.dividends'))
            ->assertOk()
            ->assertSee('Dividend history will be published here');
    }

    public function test_published_documents_list_on_their_category_page_and_drafts_do_not(): void
    {
        $financials = InvestorDocumentType::query()->where('slug', 'financials')->firstOrFail();

        $published = InvestorDocument::factory()->published()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Audited Financial Statements FY 2023-24',
        ]);

        InvestorDocument::factory()->create([
            'type_id' => $financials->getKey(),
            'title' => 'Draft Financial Statements Nobody Sees',
        ]);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Draft Financial Statements Nobody Sees');
    }

    public function test_disclosures_page_lists_both_disclosures_and_notices(): void
    {
        $disclosureType = InvestorDocumentType::query()->where('slug', 'disclosure')->firstOrFail();

        $disclosure = InvestorDocument::factory()->published()->create([
            'type_id' => $disclosureType->getKey(),
            'title' => 'Price Sensitive Disclosure One',
        ]);

        $noticeType = InvestorDocumentType::query()->where('slug', 'notice')->firstOrFail();

        $notice = InvestorDocument::factory()->published()->create([
            'type_id' => $noticeType->getKey(),
            'title' => 'General Notice One',
        ]);

        $this->get(route('investors.disclosures'))
            ->assertOk()
            ->assertSee($disclosure->title)
            ->assertSee($notice->title);
    }

    public function test_investors_contact_page_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('investors.contact'))
            ->assertOk()
            ->assertSee('Investor relations contact details are not published yet');
    }

    public function test_investors_contact_page_renders_the_configured_investor_contact_details(): void
    {
        SiteSetting::factory()->create([
            'investor_contact_name' => 'Nusrat Jahan',
            'investor_contact_designation' => 'Company Secretary',
            'investor_email' => 'investors@borakbd.com',
            'investor_phone' => '+8801700000000',
            'registered_address' => 'Borak Mehnur, Banani, Dhaka',
        ]);

        $this->get(route('investors.contact'))
            ->assertOk()
            ->assertSee('Nusrat Jahan')
            ->assertSee('Company Secretary')
            ->assertSee('investors@borakbd.com')
            ->assertSee('+8801700000000')
            ->assertSee('Borak Mehnur, Banani, Dhaka')
            ->assertDontSee('Investor relations contact details are not published yet');
    }

    public function test_investors_contact_page_keeps_the_empty_state_when_only_a_role_is_set(): void
    {
        SiteSetting::factory()->create([
            'investor_contact_designation' => 'Company Secretary',
        ]);

        $this->get(route('investors.contact'))
            ->assertOk()
            ->assertSee('Investor relations contact details are not published yet')
            ->assertDontSee('Company Secretary</p>', false);
    }

    public function test_ipo_page_shows_no_unverified_ipo_status_wording(): void
    {
        $this->get(route('investors.ipo'))
            ->assertOk()
            ->assertSee('IPO documents are not published yet')
            ->assertDontSee('IPO application/preparation is in progress.');
    }
}
