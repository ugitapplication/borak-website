<?php

namespace Tests\Feature\Search;

use App\Models\InvestorDocument;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_a_published_project_by_name(): void
    {
        Project::factory()->published()->create([
            'name' => 'Borak Park Valley',
            'slug' => 'borak-park-valley',
        ]);

        $this->get('/search?q=Park+Valley')
            ->assertOk()
            ->assertSee('Borak Park Valley')
            ->assertSee('1 result', false);
    }

    public function test_search_finds_a_published_page_by_title(): void
    {
        Page::factory()->published()->create([
            'slug' => 'buying-guide',
            'title' => 'Buying Guide',
            'excerpt' => 'How to buy a home.',
        ]);

        $this->get('/search?q=Buying')
            ->assertOk()
            ->assertSee('Buying Guide');
    }

    public function test_search_finds_a_public_investor_document_by_title(): void
    {
        InvestorDocument::factory()->published()->create([
            'title' => 'Annual Report 2024',
        ]);

        $this->get('/search?q=Annual+Report')
            ->assertOk()
            ->assertSee('Annual Report 2024');
    }

    public function test_search_never_returns_drafts_or_gated_documents(): void
    {
        Project::factory()->create([
            'name' => 'Hidden Draft Project',
            'slug' => 'hidden-draft-project',
        ]);
        InvestorDocument::factory()->published()->gated()->create([
            'title' => 'Hidden Gated Document',
        ]);

        $this->get('/search?q=Hidden')
            ->assertOk()
            ->assertSee('No results for', false)
            ->assertDontSee('Hidden Draft Project')
            ->assertDontSee('Hidden Gated Document');
    }

    public function test_search_without_a_query_shows_a_prompt_not_an_error(): void
    {
        $this->get('/search')
            ->assertOk()
            ->assertSee('Type at least 2 characters');
    }

    public function test_a_one_character_query_is_rejected_with_guidance(): void
    {
        $this->get('/search?q=x')
            ->assertOk()
            ->assertSee('at least 2 characters');
    }

    public function test_search_results_are_noindex(): void
    {
        $this->get('/search?q=borak')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }
}
