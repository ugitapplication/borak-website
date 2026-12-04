<?php

namespace Tests\Feature\Pages;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageDoorsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_doors_section_renders_between_featured_and_what_we_do(): void
    {
        Project::factory()->published()->create(['is_featured' => true]);

        $this->makeHomepage([
            ['project_grid', $this->projectGridConfig()],
            ['doors', ['note' => null]],
            ['feature_list', $this->featureListConfig()],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $featured = strpos($content, 'Signature developments');
        $doors = strpos($content, 'id="doors"');
        $whatWeDo = strpos($content, 'Development and building materials');

        $this->assertNotFalse($featured);
        $this->assertNotFalse($doors);
        $this->assertNotFalse($whatWeDo);
        $this->assertLessThan($doors, $featured);
        $this->assertLessThan($whatWeDo, $doors);
    }

    public function test_doors_section_shows_three_doors_with_their_links(): void
    {
        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('Three doors');
        $response->assertSee('01 — Landowners');
        $response->assertSee('I own land.');
        $response->assertSee('Partner with us');
        $response->assertSee(route('contact', ['purpose' => 'landowner']), false);
        $response->assertSee('02 — Buyers');
        $response->assertSee('I need an address.');
        $response->assertSee('Find your address');
        $response->assertSee(route('projects.index'), false);
        $response->assertSee('03 — Careers');
        $response->assertSee('I want to build.');
        $response->assertSee('See open roles');
        $response->assertSee(route('contact'), false);
    }

    public function test_doors_section_has_no_bangla_text_and_no_extra_copy(): void
    {
        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();

        $doors = $this->doorsSection($content);

        // No Bangla glosses anywhere in the section.
        $this->assertStringNotContainsString('জমি', $doors);
        $this->assertStringNotContainsString('ঠিকানা', $doors);
        $this->assertStringNotContainsString('কর্মজীবন', $doors);
        $this->assertStringNotContainsString('তিনটি পথ', $doors);

        // No intro paragraph and no per-panel descriptions: the section
        // is label + headline + call to action only.
        $this->assertStringNotContainsString('Everything we do begins', $doors);
        $this->assertStringNotContainsString('Turn a family plot', $doors);
        $this->assertStringNotContainsString('Ready, rising and upcoming', $doors);
        $this->assertStringNotContainsString('Engineers, architects', $doors);
    }

    public function test_doors_section_uses_bundled_fallback_photographs(): void
    {
        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('images/landowners-hero.jpg', false);
        $response->assertSee('images/doors-careers.jpg', false);
    }

    public function test_doors_buyers_panel_uses_a_media_library_photograph_when_one_exists(): void
    {
        $media = Media::factory()->public()->create(['title' => 'Doors — Buyers']);

        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $response = $this->get('/')->assertOk();

        // The Media record's own image wins over the project cover.
        $response->assertSee(app(MediaUrlResolver::class)->url($media, 'medium'), false);
    }

    public function test_doors_buyers_panel_falls_back_to_a_published_project_cover(): void
    {
        $project = Project::factory()->published()->create();
        $media = Media::factory()->public()->create();
        $project->coverReference()->create([
            'media_id' => $media->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
            'sort_order' => 0,
        ]);

        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee(app(MediaUrlResolver::class)->url($media, 'medium'), false);
    }

    public function test_doors_section_renders_without_javascript(): void
    {
        // The no-JS fallback is structural: every panel is present, equal
        // width, with its headline and call to action in the server markup.
        $this->makeHomepage([
            ['doors', ['note' => null]],
        ]);

        $content = (string) $this->get('/')->assertOk()->getContent();
        $doors = $this->doorsSection($content);

        $this->assertStringContainsString('I own land.', strip_tags($doors));
        $this->assertStringContainsString('I need an address.', strip_tags($doors));
        $this->assertStringContainsString('I want to build.', strip_tags($doors));
        $this->assertStringNotContainsString('door--active', $doors);
        $this->assertStringNotContainsString('door--dimmed', $doors);
    }

    public function test_doors_section_is_hidden_when_its_block_is_disabled(): void
    {
        $this->makeHomepage([
            ['doors', ['note' => null], false],
        ]);

        $this->get('/')->assertOk()->assertDontSee('id="doors"', false);
    }

    private function doorsSection(string $content): string
    {
        $start = strpos($content, '<section class="doors');

        $this->assertNotFalse($start, 'The doors section did not render.');

        $end = strpos($content, '</section>', $start);

        $this->assertNotFalse($end);

        return substr($content, $start, $end - $start);
    }

    private function makeHomepage(array $blockConfigs): Page
    {
        $page = Page::factory()->published()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'excerpt' => 'Homepage excerpt.',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        foreach (array_values($blockConfigs) as $index => $blockConfig) {
            [$type, $config] = $blockConfig;

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $config,
                'is_enabled' => $blockConfig[2] ?? true,
            ]);
        }

        return $page->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function projectGridConfig(): array
    {
        return [
            'source' => 'featured',
            'eyebrow' => 'Featured projects',
            'heading' => 'Signature developments',
            'limit' => 6,
            'show_excerpt' => false,
            'show_view_all' => true,
            'view_all_label' => 'View all projects',
            'view_all_url' => '/projects',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function featureListConfig(): array
    {
        return [
            'eyebrow' => 'What we do',
            'heading' => 'Development and building materials',
            'intro' => 'The company’s public activities combine real estate development with ready-mix concrete operations.',
            'items' => [
                [
                    'title' => 'Real estate development',
                    'description' => 'BORAK develops real estate in Bangladesh.',
                    'image_media_id' => null,
                    'link_label' => 'Explore projects',
                    'link_url' => '/projects',
                ],
            ],
            'columns' => 2,
        ];
    }
}
