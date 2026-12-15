<?php

namespace Tests\Feature\Investors;

use App\Models\Committee;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestorSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_includes_investor_and_governance_hubs(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'type_id' => InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail()->getKey(),
            'media_id' => Media::factory()->document()->create()->getKey(),
        ]);

        $content = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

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
            $document->governanceUrl(),
        ] as $url) {
            $this->assertStringContainsString('<loc>'.$url.'</loc>', $content);
        }

        // The retired index pages must not be advertised as canonical.
        $this->assertStringNotContainsString('<loc>'.url('/governance/policies').'</loc>', $content);
        $this->assertStringNotContainsString('<loc>'.url('/governance/compliance').'</loc>', $content);
        $this->assertStringNotContainsString('<loc>'.url('/governance/code-of-conduct').'</loc>', $content);
    }

    public function test_sitemap_includes_published_public_documents_and_committees(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'is_gated' => false,
        ]);

        $committee = Committee::factory()->published()->create(['slug' => 'audit-committee']);

        $documentsContent = (string) $this->get('/sitemap-documents.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.$document->downloadUrl().'</loc>', $documentsContent);

        $pagesContent = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

        $this->assertStringContainsString(
            '<loc>'.route('governance.committees.show', ['slug' => $committee->slug]).'</loc>',
            $pagesContent,
        );
    }

    public function test_sitemap_excludes_draft_and_gated_documents(): void
    {
        $draft = InvestorDocument::factory()->create([
            'title' => 'Draft Financial Statements',
        ]);

        $gated = InvestorDocument::factory()->published()->create([
            'is_gated' => true,
        ]);

        Committee::factory()->create(['slug' => 'draft-committee']);

        $documentsContent = (string) $this->get('/sitemap-documents.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString($draft->downloadUrl(), $documentsContent);
        $this->assertStringNotContainsString($gated->downloadUrl(), $documentsContent);

        $pagesContent = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

        $this->assertStringNotContainsString('draft-committee', $pagesContent);
    }

    public function test_sitemap_lists_company_subpages_at_their_company_canonical_url(): void
    {
        Page::factory()->published()->create([
            'slug' => 'message-chairperson',
            'title' => 'Message from the Chairperson',
            'canonical_url' => url('/company/message-chairperson'),
        ]);

        $content = (string) $this->get('/sitemap-pages.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.url('/company/message-chairperson').'</loc>', $content);
        $this->assertStringNotContainsString('<loc>'.url('/message-chairperson').'</loc>', $content);
    }
}
