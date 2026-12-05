<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Support\Blocks\BlockRegistry;
use App\Support\Blocks\Types\IntroEraBlock;
use App\Support\Pages\HomepageSections;
use Database\Seeders\IntroEraBlockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Company intro — ERA (clean homepage rebuild, 2026-12-05).
 *
 * The intro returns as a fixed homepage section directly after Search:
 * the same verified introduction as the legacy `company_intro` block,
 * rendered in the ERA design (cream band, arch dome, word-masked serif
 * headline). The legacy block, its blade and its database row are NOT
 * deleted — they stay registered and usable on other pages; only the
 * new `intro-era` type renders on the homepage.
 */
class HomepageIntroEraTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_homepage_renders_the_era_intro_after_the_search_strip(): void
    {
        $this->createHomepageWithIntro();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('intro-era', $html);
        // The headline renders word by word inside mask spans with
        // double spaces between them, so normalize the stripped text.
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));
        $this->assertStringContainsString('Building Dhaka since 1991.', $text);
        $this->assertStringContainsString('Read our story', $html);

        // Intro sits after Search in the render. (Featured renders
        // nothing with zero published projects, so its position is
        // pinned by the registry test below instead.)
        $searchAt = strpos($html, 'role="search"');
        $introAt = strpos($html, 'intro-era');

        $this->assertNotFalse($searchAt);
        $this->assertNotFalse($introAt);
        $this->assertTrue($searchAt < $introAt, 'The intro must render after the search strip.');
    }

    public function test_legacy_company_intro_block_never_renders_on_the_homepage(): void
    {
        $page = $this->createHomepageWithIntro();

        $page->blocks()->create([
            'block_type' => 'company_intro',
            'sort_order' => 99,
            'schema_version' => 1,
            'config' => (new IntroEraBlock)->defaultConfig(),
            'label' => 'Company introduction',
            'is_enabled' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        // The legacy blade's section class must be absent; the ERA
        // section renders once, with its own class. The headline is
        // word-masked with double spaces, so count it in the
        // whitespace-normalized stripped text.
        $this->assertStringNotContainsString('intro-section', $html);
        $text = (string) preg_replace('/\s+/', ' ', strip_tags($html));
        $this->assertSame(1, substr_count($text, 'Building Dhaka since 1991.'));
        $this->assertStringContainsString('intro-era', $html);
    }

    public function test_registry_resolves_intro_as_the_third_section(): void
    {
        $page = $this->createHomepageWithIntro();

        $resolved = HomepageSections::resolve($page);

        $this->assertSame('hero-era', $resolved[0]->block_type);
        $this->assertSame('property_search', $resolved[1]->block_type);
        $this->assertSame('intro-era', $resolved[2]->block_type);
        $this->assertSame('project_grid', $resolved[3]->block_type);
    }

    public function test_intro_era_blade_carries_the_era_markers(): void
    {
        $blade = (string) file_get_contents(base_path('resources/views/pages/blocks/intro-era.blade.php'));

        $this->assertStringContainsString('data-arch', $blade);
        $this->assertStringContainsString('bg-era-cream', $blade);
        $this->assertStringContainsString('pt-36', $blade);
        $this->assertStringContainsString('data-word-reveal', $blade);
        $this->assertStringContainsString('border-era-cream', $blade);
    }

    public function test_old_design_is_still_registered_and_its_blade_still_exists(): void
    {
        $this->assertTrue(app(BlockRegistry::class)->has('company_intro'));
        $this->assertTrue(app(BlockRegistry::class)->has('intro-era'));
        $this->assertFileExists(base_path('resources/views/pages/blocks/company-intro.blade.php'));
        $this->assertFileExists(base_path('resources/views/pages/blocks/intro-era.blade.php'));
        $this->assertContains('company_intro', HomepageSections::RETIRED_TYPES);
    }

    public function test_seeder_copies_the_legacy_config_and_is_idempotent(): void
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $page->blocks()->create([
            'block_type' => 'property_search',
            'sort_order' => 1,
            'schema_version' => 1,
            'config' => [],
            'label' => 'Search',
            'is_enabled' => true,
        ]);

        $page->blocks()->create([
            'block_type' => 'company_intro',
            'sort_order' => 11,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Who we are',
                'heading' => 'Building Dhaka since 1991.',
                'body' => '<p>Seeded legacy copy.</p>',
                'statement' => 'It exemplifies innovation, integrity, quality, performance, perfection and service above all.',
                'primary_cta_label' => 'Read our story',
                'primary_cta_url' => '/company',
            ],
            'label' => 'Company introduction',
            'is_enabled' => true,
        ]);

        (new IntroEraBlockSeeder)->run();
        (new IntroEraBlockSeeder)->run();

        $intros = $page->blocks()->where('block_type', 'intro-era')->get();

        $this->assertCount(1, $intros);
        $this->assertSame('Building Dhaka since 1991.', $intros->first()->config['heading']);
        $this->assertSame('<p>Seeded legacy copy.</p>', $intros->first()->config['body']);
        $this->assertSame(2, (int) $intros->first()->sort_order);
        $this->assertTrue((bool) $intros->first()->is_enabled);

        // The legacy block is untouched: same row, same sort, still on.
        $legacy = $page->blocks()->where('block_type', 'company_intro')->first();
        $this->assertSame(12, (int) $legacy->sort_order);
        $this->assertTrue((bool) $legacy->is_enabled);
    }

    private function createHomepageWithIntro(): Page
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $blocks = [
            ['block_type' => 'hero-era', 'config' => ['background_media_id' => null, 'note' => null]],
            ['block_type' => 'property_search', 'config' => []],
            ['block_type' => 'intro-era', 'config' => (new IntroEraBlock)->defaultConfig()],
            ['block_type' => 'project_grid', 'config' => [
                'source' => 'featured',
                'eyebrow' => 'Featured projects',
                'heading' => 'Signature developments',
                'limit' => 6,
                'show_excerpt' => false,
                'show_view_all' => true,
                'view_all_label' => 'View all projects',
                'view_all_url' => '/projects',
            ]],
        ];

        foreach ($blocks as $sortOrder => $block) {
            $page->blocks()->create([
                'block_type' => $block['block_type'],
                'sort_order' => $sortOrder,
                'schema_version' => 1,
                'config' => $block['config'],
                'label' => $block['block_type'],
                'is_enabled' => true,
            ]);
        }

        return $page;
    }
}
