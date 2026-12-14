<?php

namespace Tests\Feature\Pages;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Long-form legal pages render one stored HTML body. These tests cover the
 * three things that body depends on: it is visible (not gated behind an
 * entrance animation), the hero title is not printed twice, and a long
 * document gets an in-page index.
 */
class LegalPageRenderingTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_the_body_is_not_hidden_behind_a_reveal_animation(): void
    {
        $this->publishedLegalPage('<p>First paragraph.</p>');

        $this->get('/cookies')
            ->assertOk()
            ->assertSee('<div class="page__content prose">', false)
            ->assertDontSee('<div class="page__content prose" data-reveal', false);
    }

    public function test_the_hero_title_is_not_repeated_by_the_body_heading(): void
    {
        $this->publishedLegalPage('<h1>Cookie Policy</h1><p>First paragraph.</p>');

        $this->get('/cookies')
            ->assertOk()
            ->assertDontSee('<h1>Cookie Policy</h1>', false)
            ->assertSee('First paragraph.');
    }

    public function test_a_long_document_gets_an_in_page_index(): void
    {
        $this->publishedLegalPage(
            '<h2>1. Introduction</h2><p>One.</p>'
            .'<h2>2. What Are Cookies?</h2><p>Two.</p>'
            .'<h2>3. Contact</h2><p>Three.</p>',
        );

        $this->get('/cookies')
            ->assertOk()
            ->assertSee('On this page')
            ->assertSee('href="#section-1-introduction"', false)
            ->assertSee('href="#section-2-what-are-cookies"', false)
            ->assertSee('<h2 id="section-2-what-are-cookies">', false);
    }

    public function test_a_short_page_gets_no_index(): void
    {
        $this->publishedLegalPage('<h2>1. Introduction</h2><p>One.</p>');

        $this->get('/cookies')
            ->assertOk()
            ->assertDontSee('On this page');
    }

    private function publishedLegalPage(string $content): Page
    {
        return Page::factory()->published()->create([
            'slug' => 'cookies',
            'title' => 'Cookie Policy',
            'content' => $content,
        ]);
    }
}
