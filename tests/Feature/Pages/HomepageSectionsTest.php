<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageSectionsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    /**
     * The fixed-template foundation: the homepage renders its sections in
     * the order owned by HomepageSections, even when the editor's block
     * order is the exact reverse. Sort order must never move a section.
     */
    public function test_homepage_renders_sections_in_fixed_order_regardless_of_block_order(): void
    {
        $page = $this->createHomepage();
        Person::factory()->published()->create(['name' => 'Test Leader']);

        // Deliberately reversed editor order: CTA first, hero last.
        $this->addBlock($page, 'cta', 0, [
            'heading' => 'Speak with the company',
            'description' => 'For company and project enquiries, contact the BORAK team.',
            'button_label' => 'Contact us',
            'button_url' => '/contact',
        ]);
        $this->addBlock($page, 'notice', 1, [
            'eyebrow' => 'Investor relations',
            'body' => 'IPO application/preparation is in progress.',
            'tone' => 'brand',
            'cta_label' => 'Contact us',
            'cta_url' => '/contact',
        ]);
        $this->addBlock($page, 'leadership_grid', 2, [
            'eyebrow' => 'Leadership',
            'heading' => 'The people steering the company',
            'intro' => 'Board and executive records appear here.',
            'type' => 'all',
            'limit' => 4,
            'show_link' => true,
        ]);
        $this->addBlock($page, 'timeline', 3, [
            'eyebrow' => 'Our history',
            'heading' => 'Milestones in our history',
            'intro' => 'Verified milestones.',
            'items' => [['year' => '1991', 'title' => 'Incorporated', 'description' => null]],
        ]);
        $this->addBlock($page, 'feature_list', 4, [
            'eyebrow' => 'What we do',
            'heading' => 'Development and building materials',
            'intro' => 'The company’s public activities.',
            'items' => [['title' => 'Real estate development', 'description' => 'BORAK develops real estate.']],
            'columns' => 3,
        ]);
        $this->addBlock($page, 'editorial', 5, [
            'eyebrow' => 'Who we are',
            'heading' => 'A company with a long history',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'media_position' => 'right',
            'cta_label' => 'Read the company profile',
            'cta_url' => '/company',
            'tone' => 'default',
        ]);
        $this->addBlock($page, 'property_search', 6, []);
        $this->addBlock($page, 'hero', 7, $this->heroConfig());

        $html = $this->get('/')->assertOk()->getContent();

        $positions = [];
        foreach ([
            // The hero heading renders split across two spans ("Built" /
            // "for life."), so the eyebrow is the contiguous hero marker.
            'Dhaka · Est. 1991 · A concern of Unique Group',
            'Search by name, area or location',
            // ERA port (Phase 1): Featured sits third and Leadership
            // fourth — the user-first order is find, then trust. The
            // intro still comes before history and "What we do".
            'The people steering the company',
            'A company with a long history',
            // History sits directly after the intro.
            'Milestones in our history',
            'Development and building materials',
            'IPO application/preparation is in progress.',
            'Speak with the company',
        ] as $marker) {
            $position = strpos($html, $marker);

            $this->assertNotFalse($position, "Expected the homepage to contain: {$marker}");
            $positions[] = $position;
        }

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Homepage sections must render in fixed order, not editor order.');
    }

    /**
     * The admin on/off toggle is the block's "Visible on the page" switch:
     * a disabled section renders nothing, and the sections around it keep
     * their fixed positions.
     */
    public function test_a_disabled_homepage_section_does_not_render(): void
    {
        $page = $this->createHomepage();
        $this->addBlock($page, 'hero', 0, $this->heroConfig());
        $this->addBlock($page, 'editorial', 1, [
            'eyebrow' => 'Who we are',
            'heading' => 'A company with a long history',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'media_position' => 'right',
            'cta_label' => null,
            'cta_url' => null,
            'tone' => 'default',
        ], false);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dhaka · Est. 1991 · A concern of Unique Group')
            ->assertDontSee('A company with a long history');
    }

    /**
     * The intro prefers the company_intro block over the legacy editorial
     * block: with both enabled, the company intro renders and the dormant
     * editorial never appears — not even appended after the fixed sections.
     */
    public function test_company_intro_is_preferred_over_the_legacy_editorial_intro(): void
    {
        $page = $this->createHomepage();
        $this->addBlock($page, 'editorial', 0, [
            'eyebrow' => 'Who we are',
            'heading' => 'A company with a long history',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'media_position' => 'right',
            'cta_label' => 'Read the company profile',
            'cta_url' => '/company',
            'tone' => 'default',
        ]);
        $this->addBlock($page, 'company_intro', 1, [
            'eyebrow' => 'Who we are',
            'heading' => 'Building Dhaka since 1991.',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'secondary_media_id' => null,
            'image_label' => 'Est. 1991 · Dhaka',
            'primary_cta_label' => 'Read our story',
            'primary_cta_url' => '/company',
            'secondary_cta_label' => 'Speak with our team',
            'secondary_cta_url' => '/contact',
        ]);
        $this->addBlock($page, 'hero', 2, $this->heroConfig());

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Building Dhaka since 1991.')
            ->assertDontSee('A company with a long history');
    }

    /**
     * The dates are the timeline block's job: disabling it turns the
     * dates off while the intro stands alone, with no code change.
     */
    public function test_disabling_the_timeline_turns_the_dates_off_while_the_intro_stays(): void
    {
        $page = $this->createHomepage();
        $this->addBlock($page, 'hero', 0, $this->heroConfig());
        $this->addBlock($page, 'company_intro', 1, [
            'eyebrow' => 'Who we are',
            'heading' => 'Building Dhaka since 1991.',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'secondary_media_id' => null,
            'image_label' => 'Est. 1991 · Dhaka',
            'primary_cta_label' => 'Read our story',
            'primary_cta_url' => '/company',
            'secondary_cta_label' => 'Speak with our team',
            'secondary_cta_url' => '/contact',
        ]);
        $this->addBlock($page, 'timeline', 2, [
            'eyebrow' => 'Our history',
            'heading' => 'Milestones in our history',
            'intro' => 'Verified milestones.',
            'items' => [['year' => '1991', 'title' => 'Incorporated', 'description' => null]],
        ], false);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Building Dhaka since 1991.')
            ->assertDontSee('Milestones in our history')
            ->assertDontSee('Incorporated');
    }

    /**
     * A block whose type is not a fixed section (an editor's one-off)
     * still renders, appended after the fixed sections in editor order —
     * the fixed spine never locks an editor out of adding content.
     */
    public function test_an_unregistered_block_renders_after_the_fixed_sections(): void
    {
        $page = $this->createHomepage();
        $this->addBlock($page, 'rich_text', 0, ['content' => '<p>One-off homepage note.</p>']);
        $this->addBlock($page, 'hero', 1, $this->heroConfig());
        $this->addBlock($page, 'cta', 2, [
            'heading' => 'Speak with the company',
            'description' => 'For company and project enquiries.',
            'button_label' => 'Contact us',
            'button_url' => '/contact',
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $cta = strpos($html, 'Speak with the company');
        $note = strpos($html, 'One-off homepage note.');

        $this->assertNotFalse($cta);
        $this->assertNotFalse($note);
        $this->assertGreaterThan($cta, $note, 'A one-off block must render after the fixed sections.');
    }

    /**
     * The Featured projects slot only ever shows published projects: a
     * grid naming a draft project renders nothing for it, and a published
     * project appears in its fixed slot — ERA port (Phase 1): the
     * user-first order puts Featured before the company introduction,
     * so a visitor finds projects first.
     */
    public function test_featured_projects_slot_shows_only_published_projects_in_place(): void
    {
        $page = $this->createHomepage();
        $category = ProjectCategory::factory()->create();
        $draft = Project::factory()->create([
            'category_id' => $category->getKey(),
            'name' => 'Draft Project Name',
            'publication_status' => PublicationStatus::Draft,
        ]);
        $published = Project::factory()->published()->create([
            'category_id' => $category->getKey(),
            'name' => 'Published Project Name',
        ]);

        $this->addBlock($page, 'editorial', 0, [
            'eyebrow' => 'Who we are',
            'heading' => 'A company with a long history',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => null,
            'media_position' => 'right',
            'cta_label' => null,
            'cta_url' => null,
            'tone' => 'default',
        ]);
        $this->addBlock($page, 'project_grid', 1, [
            'project_ids' => [$draft->getKey(), $published->getKey()],
            'columns' => 3,
            'limit' => 6,
            'show_excerpt' => true,
        ]);
        $this->addBlock($page, 'hero', 2, $this->heroConfig());

        $html = $this->get('/')
            ->assertOk()
            ->assertSee('Published Project Name')
            ->assertDontSee('Draft Project Name')
            ->getContent();

        $intro = strpos($html, 'A company with a long history');
        $card = strpos($html, 'Published Project Name');

        $this->assertNotFalse($intro);
        $this->assertNotFalse($card);
        $this->assertLessThan($intro, $card, 'Featured projects must sit before the company introduction.');
    }

    /**
     * The header overlay follows the hero section, not the editor order:
     * with the search block dragged above the hero, the header must still
     * overlay the hero image.
     */
    public function test_header_overlay_follows_the_hero_section_not_block_order(): void
    {
        $page = $this->createHomepage();
        $media = Media::factory()->create([
            'visibility' => Media::VISIBILITY_PUBLIC,
            'category' => Media::CATEGORY_IMAGE,
        ]);
        $this->addBlock($page, 'property_search', 0, []);
        $this->addBlock($page, 'hero', 1, $this->heroConfig($media->getKey()));

        $this->get('/')
            ->assertOk()
            ->assertSee('site-header--overlay');
    }

    private function createHomepage(): Page
    {
        return Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function addBlock(Page $page, string $type, int $sortOrder, array $config, bool $enabled = true): void
    {
        $page->blocks()->create([
            'block_type' => $type,
            'sort_order' => $sortOrder,
            'schema_version' => 1,
            'config' => $config,
            'label' => $type,
            'is_enabled' => $enabled,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function heroConfig(?int $backgroundMediaId = null): array
    {
        return [
            'eyebrow' => 'Dhaka · Est. 1991 · A concern of Unique Group',
            'heading' => 'Built for life.',
            'description' => null,
            'background_media_id' => $backgroundMediaId,
            'cta_label' => 'Explore projects',
            'cta_url' => '/projects',
            'secondary_cta_label' => 'For landowners',
            'secondary_cta_url' => '/contact?purpose=landowner',
            'spotlight_project_id' => null,
            'align' => 'left',
        ];
    }
}
