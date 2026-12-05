<?php

namespace Tests\Feature\Company;

use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CorporateBlocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_corporate_blocks_render_on_the_cms_homepage(): void
    {
        $home = Page::factory()->published()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        Person::factory()->published()->create([
            'name' => 'Published Block Person',
            'display_order' => 1,
        ]);
        Person::factory()->draft()->create([
            'name' => 'Draft Block Person',
            'display_order' => 2,
        ]);

        $blocks = [
            ['hero', [
                'eyebrow' => 'BORAK',
                'heading' => 'Homepage hero marker',
                'description' => 'A verified homepage introduction.',
                'background_media_id' => null,
                'cta_label' => 'Explore the company',
                'cta_url' => '/company',
                'align' => 'left',
            ]],
            ['editorial', [
                'eyebrow' => 'Who we are',
                'heading' => 'Editorial block marker',
                'body' => '<p>Safe editorial body.</p><script>alert(1)</script>',
                'media_id' => null,
                'media_position' => 'right',
                'cta_label' => null,
                'cta_url' => null,
                'tone' => 'default',
            ]],
            ['feature_list', [
                'eyebrow' => 'What we do',
                'heading' => 'Feature list marker',
                'intro' => 'Authoritative capability statements.',
                'items' => [
                    ['title' => 'Real estate development', 'description' => 'A verified activity.'],
                    ['title' => 'Ready-mix concrete', 'description' => 'A verified activity.'],
                ],
                'columns' => 2,
            ]],
            ['leadership_grid', [
                'eyebrow' => 'Leadership',
                'heading' => 'Leadership block marker',
                'intro' => 'Published records only.',
                'type' => 'all',
                'limit' => 4,
                'show_link' => true,
            ]],
            ['notice', [
                'eyebrow' => 'Investor relations',
                'body' => 'IPO application/preparation is in progress.',
                'tone' => 'brand',
                'cta_label' => 'Contact us',
                'cta_url' => '/contact',
            ]],
        ];

        foreach (array_values($blocks) as $index => $block) {
            PageBlock::query()->create([
                'page_id' => $home->getKey(),
                'block_type' => $block[0],
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $block[1],
                'label' => null,
                'is_enabled' => true,
            ]);
        }

        $response = $this->get('/')->assertOk();

        // The hero headline is word-masked (one span per word), so its
        // text is asserted as rendered text, and block order is asserted
        // on the stripped text, where the words read as one statement.
        $response->assertSeeText('Homepage hero marker');

        $text = strip_tags((string) $response->getContent());
        // ERA Phase 1 user-first registry order: hero, leadership, intro
        // (editorial), what we do (feature list) — the authored sort_order
        // above does not decide the render order, the registry does.
        $markers = ['Homepage hero marker', 'Leadership block marker', 'Editorial block marker', 'Feature list marker'];
        $positions = array_map(fn (string $marker): int|false => strpos($text, $marker), $markers);
        $this->assertNotContains(false, $positions);

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);

        $response->assertSee('Safe editorial body.');
        $response->assertDontSee('alert(1)');
        $response->assertSee('Real estate development');
        $response->assertSee('Published Block Person');
        $response->assertDontSee('Draft Block Person');
        $response->assertSee('IPO application/preparation is in progress.');
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_leadership_block_fails_closed_when_no_people_are_published(): void
    {
        $home = Page::factory()->published()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        Person::factory()->draft()->create(['name' => 'Hidden Leadership Person']);

        PageBlock::query()->create([
            'page_id' => $home->getKey(),
            'block_type' => 'leadership_grid',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Leadership',
                'heading' => 'Leadership block marker',
                'intro' => null,
                'type' => 'all',
                'limit' => 4,
                'show_link' => true,
            ],
            'label' => Str::uuid()->toString(),
            'is_enabled' => true,
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertDontSee('Leadership block marker');
        $response->assertDontSee('Hidden Leadership Person');
    }
}
