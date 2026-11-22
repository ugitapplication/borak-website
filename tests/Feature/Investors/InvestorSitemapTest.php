<?php

namespace Tests\Feature\Investors;

use App\Enums\InvestorDocumentCategory;
use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestorSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_includes_investor_and_governance_hubs(): void
    {
        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach ([
            route('investors.index'),
            route('investors.financials'),
            route('investors.annual-reports'),
            route('investors.agm'),
            route('investors.dividends'),
            route('investors.shareholding'),
            route('investors.ipo'),
            route('investors.disclosures'),
            route('investors.contact'),
            route('governance.index'),
            route('governance.committees'),
            route('governance.policies'),
            route('governance.compliance'),
        ] as $url) {
            $this->assertStringContainsString('<loc>'.$url.'</loc>', $content);
        }
    }

    public function test_sitemap_includes_published_public_documents_and_committees(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'is_gated' => false,
        ]);

        $committee = Committee::factory()->published()->create(['slug' => 'audit-committee']);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.$document->downloadUrl().'</loc>', $content);
        $this->assertStringContainsString(
            '<loc>'.route('governance.committees.show', ['slug' => $committee->slug]).'</loc>',
            $content,
        );
    }

    public function test_sitemap_excludes_draft_and_gated_documents(): void
    {
        $draft = InvestorDocument::factory()->create([
            'category' => InvestorDocumentCategory::Financials,
            'title' => 'Draft Financial Statements',
        ]);

        $gated = InvestorDocument::factory()->published()->create([
            'category' => InvestorDocumentCategory::Financials,
            'is_gated' => true,
        ]);

        Committee::factory()->create(['slug' => 'draft-committee']);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString($draft->downloadUrl(), $content);
        $this->assertStringNotContainsString($gated->downloadUrl(), $content);
        $this->assertStringNotContainsString('draft-committee', $content);
    }

    public function test_sitemap_lists_company_subpages_at_their_company_canonical_url(): void
    {
        Page::factory()->published()->create([
            'slug' => 'message-chairperson',
            'title' => 'Message from the Chairperson',
            'canonical_url' => url('/company/message-chairperson'),
        ]);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.url('/company/message-chairperson').'</loc>', $content);
        $this->assertStringNotContainsString('<loc>'.url('/message-chairperson').'</loc>', $content);
    }
}
