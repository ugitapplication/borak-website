<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use Database\Seeders\Phase3BlocksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Featured Projects — ERA restyle (2026-12-05): the template's
 * "Landmarks of Dhaka" header (a huge stacked serif title, one word
 * per line, with the fill-rising "View all projects" pill), the
 * reference grid card (two big landscape cards per row, huge
 * uppercase serif name, address in small caps, status as an outlined
 * pill, a visible View project link, no filter chips, no category
 * tag, no hover panel), and the availability pills (For sale /
 * For rent — two independent toggles, both on renders one
 * "For sale & rent" pill).
 */
class HomepageFeaturedEraTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_availability_columns_exist_and_are_cast_to_boolean(): void
    {
        $this->assertTrue(Schema::hasColumn('projects', 'is_for_sale'));
        $this->assertTrue(Schema::hasColumn('projects', 'is_for_rent'));

        $project = new Project;

        $this->assertContains('is_for_sale', $project->getFillable());
        $this->assertContains('is_for_rent', $project->getFillable());
        $this->assertSame('boolean', $project->getCasts()['is_for_sale']);
        $this->assertSame('boolean', $project->getCasts()['is_for_rent']);
    }

    public function test_featured_header_renders_the_stacked_landmarks_title_and_fill_pill(): void
    {
        $this->createPublishedFeaturedProject('Borak Test Residence', true, false);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        // Cream section, stacked title (one word per line — the
        // contiguous heading never appears in the markup).
        $this->assertStringContainsString('bg-era-cream', $html);
        $this->assertStringContainsString('featured-era__title', $html);
        $this->assertStringContainsString('>Landmarks<', $html);
        $this->assertStringContainsString('>Borak<', $html);
        $this->assertStringNotContainsString('Landmarks of Borak', $html);
        $this->assertStringContainsString('Selected Projects', $html);

        // The View all pill carries the template's rising fill and
        // the rolling label.
        $this->assertStringContainsString('featured-era__view-all', $html);
        $this->assertStringContainsString('featured-era__view-all-fill', $html);
        $this->assertStringContainsString('featured-era__view-all-label', $html);
        $this->assertStringContainsString('href="/projects"', $html);
    }

    public function test_availability_pill_renders_for_sale_only(): void
    {
        $this->createPublishedFeaturedProject('Borak Sale Residence', true, false);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('For sale', $html);
        $this->assertStringNotContainsString('For rent', $html);
    }

    public function test_availability_pill_renders_for_rent_only(): void
    {
        $this->createPublishedFeaturedProject('Borak Rent Tower', false, true);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('For rent', $html);
        $this->assertStringNotContainsString('For sale', $html);
    }

    public function test_availability_pill_combines_when_both_are_on(): void
    {
        $this->createPublishedFeaturedProject('Borak Sale And Rent Tower', true, true);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        // One combined pill (the & is escaped in the markup); never
        // two separate pills.
        $this->assertStringContainsString('For sale &amp; rent', $html);
        $this->assertSame(1, substr_count($html, 'For sale &amp; rent'));
        $this->assertStringNotContainsString('>For sale<', $html);
        $this->assertStringNotContainsString('>For rent<', $html);
    }

    public function test_no_availability_pill_when_neither_is_on(): void
    {
        $this->createPublishedFeaturedProject('Borak Plain Residence', false, false);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('For sale', $html);
        $this->assertStringNotContainsString('For rent', $html);
    }

    public function test_card_meta_shows_address_status_pill_and_excerpt(): void
    {
        $this->createPublishedFeaturedProject('Borak Test Residence', false, false);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Baridhara, Dhaka', $html);
        $this->assertStringContainsString('Ongoing', $html);
        $this->assertStringContainsString('A quiet residential address in Baridhara.', $html);
        $this->assertStringContainsString('View project', $html);
    }

    public function test_featured_renders_the_reference_two_column_grid_card(): void
    {
        $this->createPublishedFeaturedProject('Borak Test Residence', false, false);
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        // The reference grid (2026-12-05): two big landscape cards
        // per row — no carousel track, no arrows, no vertical
        // category tag, no hover panel. The card measures are the
        // template's own (ProjectsPage.tsx + index.css): image 4/3,
        // name clamp(28px, 2.4vw, 40px), status pill 9px bold,
        // description 13px, View project link 11px bold.
        $this->assertStringContainsString('md:grid-cols-2', $html);
        $this->assertStringContainsString('aspect-[4/3]', $html);
        $this->assertStringContainsString('gap-x-6', $html);
        $this->assertStringNotContainsString('featured-track-', $html);
        $this->assertStringNotContainsString('data-showcase-prev', $html);
        $this->assertStringNotContainsString('data-showcase-next', $html);
        $this->assertStringNotContainsString('aspect-[3/4]', $html);
        $this->assertStringNotContainsString('aspect-[3/2]', $html);
        $this->assertStringNotContainsString('[writing-mode:vertical-rl]', $html);
        $this->assertStringNotContainsString('bg-surface-dark/90', $html);

        // The name is the uppercase serif of the reference — the
        // stored title-case name is uppercased by CSS, so the markup
        // keeps the name intact for SEO and screen readers. The font
        // is the template's display serif (Gloock), not the body
        // serif — that is the difference HASAN saw on mobile. The
        // size is the template's clamp, not a guessed 40px/48px.
        $this->assertStringContainsString('font-display text-[clamp(28px,2.4vw,40px)]', $html);
        $this->assertStringContainsString('leading-none tracking-[-0.02em]', $html);
        $this->assertStringContainsString('Borak Test Residence', $html);

        // The meta row: location 11px regular at 0.6 opacity, status
        // pill 9px bold, 28px high. The description is 13px; the
        // View project link is 11px bold, small-caps, always visible.
        $this->assertStringContainsString('text-[11px] leading-[1.455] font-normal tracking-[0.048em]', $html);
        $this->assertStringContainsString('h-7 items-center rounded-full border border-line px-3.5 text-[9px] font-bold tracking-[0.16em]', $html);
        $this->assertStringContainsString('text-[13px] leading-[1.6] tracking-[-0.024em]', $html);
        $this->assertStringContainsString('text-[11px] font-bold tracking-[0.048em] text-accent uppercase', $html);
        $this->assertStringContainsString('text-accent uppercase', $html);
    }

    public function test_featured_title_uses_the_template_display_font(): void
    {
        // The "Landmarks of Borak" title is a display heading, so it
        // uses the template's display serif (Gloock) — the same font
        // as the card names — not the body serif.
        $css = (string) file_get_contents(resource_path('css/design-system/motion.css'));

        $this->assertStringContainsString('.featured-era__title', $css);

        $titleRule = (string) strstr($css, '.featured-era__title');
        $titleRule = (string) strtok($titleRule, '}');

        $this->assertStringContainsString('font-family: var(--font-display);', $titleRule);
    }

    public function test_excerpt_that_only_repeats_the_name_is_hidden(): void
    {
        $this->createPublishedFeaturedProject('Borak Mehnur', false, false, 'BOrak mehnur');
        $this->createHomepageWithFeatured();

        $html = $this->get('/')->assertOk()->getContent();

        // The name renders once (the heading); the stored
        // description that only repeats it never renders as a line.
        $this->assertSame(1, substr_count($html, 'Borak Mehnur'));
        $this->assertStringNotContainsString('BOrak mehnur', $html);
    }

    public function test_seeder_renames_the_old_defaults_but_leaves_custom_copy_alone(): void
    {
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $old = $page->blocks()->create([
            'block_type' => 'project_grid',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'source' => 'featured',
                'eyebrow' => 'Featured projects',
                'heading' => 'Signature developments',
                'limit' => 6,
                'show_excerpt' => false,
                'show_view_all' => true,
                'view_all_label' => 'View all projects',
                'view_all_url' => '/projects',
            ],
            'label' => 'Featured projects',
            'is_enabled' => true,
        ]);

        $this->seed(Phase3BlocksSeeder::class);

        $config = $old->fresh()->config;

        $this->assertSame('Landmarks of Borak', $config['heading']);
        $this->assertSame('Selected Projects', $config['eyebrow']);
        $this->assertTrue($config['show_excerpt']);

        $old->update(['config' => array_merge($old->fresh()->config, [
            'heading' => 'Our finest work',
            'eyebrow' => 'Hand-picked',
        ])]);

        $this->seed(Phase3BlocksSeeder::class);

        $config = $old->fresh()->config;

        $this->assertSame('Our finest work', $config['heading']);
        $this->assertSame('Hand-picked', $config['eyebrow']);
    }

    private function createPublishedFeaturedProject(string $name, bool $forSale, bool $forRent, ?string $shortDescription = 'A quiet residential address in Baridhara.'): Project
    {
        $category = ProjectCategory::query()->firstOrCreate(
            ['slug' => 'residential'],
            ['name' => 'Residential'],
        );

        return Project::factory()->create([
            'name' => $name,
            'category_id' => $category->getKey(),
            'area' => 'Baridhara',
            'city' => 'Dhaka',
            'short_description' => $shortDescription,
            'publication_status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
            'project_status' => ProjectStatus::Ongoing,
            'is_featured' => true,
            'is_for_sale' => $forSale,
            'is_for_rent' => $forRent,
        ]);
    }

    private function createHomepageWithFeatured(): void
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
            ['block_type' => 'project_grid', 'config' => [
                'source' => 'featured',
                'eyebrow' => 'Selected Projects',
                'heading' => 'Landmarks of Borak',
                'limit' => 6,
                'show_excerpt' => true,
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
    }
}
