<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use App\Support\Roles;
use Database\Seeders\AboutPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * The About page (`/about-us`): a blocks page seeded with the company's
 * own about copy — hero, the ten sections in the live page's order, and
 * the two leaders' full messages from their People records.
 */
class AboutPageTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    /**
     * Run the About seeder with every photograph download failing, the
     * graceful path: sections seed without images instead of failing.
     */
    private function seedAboutPage(): void
    {
        Http::fake(['*' => Http::response('Not found', 404)]);

        $this->seed(AboutPageSeeder::class);
    }

    public function test_seeded_about_page_renders_every_section_in_order(): void
    {
        $this->seedAboutPage();

        $response = $this->get('/about-us')->assertOk();

        // The blocks template gives the page no article header: the hero
        // is the page's single main heading.
        $response->assertDontSee('page__header', false);
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));

        $response->assertSeeInOrder([
            'Shaping',
            'Setting trends and shaping new standards of lifestyle in real estate development',
            'Who We Are',
            'THE WESTIN DHAKA',
            'blueprint is our passion',
            'Hospitality',
            'We Belong',
            'Unique Group (UG) is one of the largest',
            'Foundation of Passion',
            'The dream started in 1991',
            'Our Values',
            'We value you more than anything else',
            'Attitude',
            'CSR',
            'Vision and Mission',
            'Built for life',
            'Our Logo and Statement',
            'symbolic reflection of our passion',
            'Company Profile',
            'C-20980(719)/91',
            'Our Journey',
            'The Unique Group begins',
            'Public limited company',
            'Company Charter',
            'This is what you can trust us for',
            'Message from the Chairperson',
            'Mrs Salina Ali',
            'Message from the Managing Director',
            'Mr Mohd Noor Ali',
            'enhancing lives and creating lasting value',
        ]);

        // The unverified "Do good and do well" line is omitted from the
        // About render (the stored People record is untouched; the data
        // fix itself is the company's call).
        $response->assertDontSee('Do good');
        $response->assertDontSee('DO GOOD');

        // The motion and magazine treatments are in the markup: the hero
        // headline rises from word masks, the page carries the
        // blocks-template scope, and Who We Are opens with a drop cap.
        // (The image-column reveals need media, which this seed omits.)
        $response->assertSee('word-mask__inner', false);
        $response->assertSee('blocks-template', false);
        $response->assertSee('prose--dropcap', false);

        $response->assertSee('id="message-chairperson"', false);
        $response->assertSee('id="message-md"', false);
    }

    public function test_about_seeder_is_idempotent(): void
    {
        $this->seedAboutPage();
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        $this->assertSame(13, $page->blocks()->count());
        $this->assertSame(2, Person::query()->count());
    }

    public function test_seeded_about_page_has_a_journey_timeline_instead_of_the_statistics_strip(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();
        $blocks = $page->blocks()->orderBy('sort_order')->get();

        $this->assertSame(
            ['hero', 'about-editorial', 'about-editorial', 'about-editorial', 'about-feature-list', 'about-feature-list', 'about-editorial', 'about-editorial', 'about-timeline', 'about-editorial', 'about-leader-message', 'about-leader-message', 'cta'],
            $blocks->pluck('block_type')->all(),
        );

        $journey = $blocks->firstWhere('block_type', 'about-timeline');

        $this->assertSame(
            ['1982', '1991', '1996', '2010'],
            collect($journey->config['items'])->pluck('year')->all(),
        );
    }

    public function test_the_page_closes_with_an_invitation_band(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();
        $closing = $page->blocks()->orderBy('sort_order')->get()->last();

        $this->assertSame('cta', $closing->block_type);
        $this->assertSame('band', $closing->config['style']);
        $this->assertSame('Become part of', $closing->config['heading']);
        $this->assertSame('Borak\'s Blueprint', $closing->config['heading_accent']);
        $this->assertSame('/projects', $closing->config['button_url']);
        $this->assertSame('/contact', $closing->config['secondary_button_url']);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('Borak&#039;s Blueprint', false)
            ->assertSee('Explore projects')
            ->assertSee('href="/projects"', false)
            ->assertSee('href="/contact"', false);

        // The sync appends the band to a page seeded before it existed,
        // exactly once, and never overwrites an edited one.
        $closing->delete();
        $this->seedAboutPage();

        $appended = $page->blocks()->where('block_type', 'cta')->sole();
        $appended->forceFill(['config' => array_merge((array) $appended->config, ['heading' => 'An editor rewrote this heading'])])->save();

        $this->seedAboutPage();

        $this->assertSame(1, $page->blocks()->where('block_type', 'cta')->count());
        $this->assertSame('An editor rewrote this heading', $page->blocks()->where('block_type', 'cta')->sole()->config['heading']);
    }

    public function test_seeder_turns_the_seeded_closing_panel_into_the_band(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        // Roll the closing block back to the contained panel the first
        // version seeded: one long heading, no style, no second button.
        $page->blocks()->where('block_type', 'cta')->sole()->forceFill([
            'config' => [
                'eyebrow' => 'Since 1991',
                'heading' => 'Become part of Borak\'s Blueprint',
                'description' => 'Explore the residences and commercial landmarks we are building, or speak with our sales team about finding your place in one.',
                'button_label' => 'Explore projects',
                'button_url' => '/projects',
            ],
        ])->save();

        $this->seedAboutPage();

        $upgraded = $page->blocks()->where('block_type', 'cta')->sole();

        $this->assertSame('band', $upgraded->config['style']);
        $this->assertSame('Become part of', $upgraded->config['heading']);
        $this->assertSame('Borak\'s Blueprint', $upgraded->config['heading_accent']);
        $this->assertSame('Contact', $upgraded->config['secondary_button_label']);
    }

    public function test_seeded_logo_sections_carry_the_contain_fit(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        // The two logo sections render their marks whole; the sync also
        // repairs the fit on a page seeded before the option existed.
        foreach (['We Belong', 'Our Logo and Statement'] as $label) {
            $block = $page->blocks()->where('label', $label)->sole();
            $block->forceFill(['config' => array_merge((array) $block->config, ['media_fit' => null])])->save();
        }

        $this->seedAboutPage();

        foreach (['We Belong', 'Our Logo and Statement'] as $label) {
            $block = $page->blocks()->where('label', $label)->sole();
            $this->assertSame('contain', $block->config['media_fit'], $label);
        }
    }

    public function test_seeder_upgrade_syncs_a_page_seeded_by_the_first_version(): void
    {
        // Media the seeder finds by title, so no download is attempted
        // for these; every other download fails under the fake.
        $heroMedia = Media::factory()->public()->create(['title' => 'About — Borak Mehnur']);
        $whoWeAreMedia = Media::factory()->public()->create(['title' => 'About — Who We Are']);
        $mdMedia = Media::factory()->public()->create(['title' => 'About — Managing Director portrait']);
        $stockMedia = Media::factory()->public()->create(['title' => 'About — Foundation of Passion']);

        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        // Roll the page back to the first version's shape: statistics
        // strip instead of the journey, the stock photograph on
        // Foundation, Who We Are without its magazine treatment, an
        // empty hero background — plus one heading an editor changed,
        // which the sync must never overwrite.
        $page->blocks()->where('block_type', 'about-timeline')->delete();

        PageBlock::query()->create([
            'page_id' => $page->getKey(),
            'block_type' => 'statistics',
            'sort_order' => 8,
            'schema_version' => 1,
            'label' => 'Company facts',
            'is_enabled' => true,
            'config' => [
                'items' => [
                    ['label' => 'Incorporated', 'value' => '1991', 'description' => 'Reg. No. C-20980(719)/91 — 18 August 1991, Dhaka'],
                    ['label' => 'Commercial operations', 'value' => '1996', 'description' => 'The company began its commercial operation'],
                    ['label' => 'Public limited company', 'value' => '2010', 'description' => 'Converted 28 August 2010; share value split from Tk. 100 to Tk. 10'],
                    ['label' => 'Ready-mix concrete units', 'value' => '2', 'description' => 'Patira-Khilkhet, Dhaka and Nillnagar-Konabari, Gazipur'],
                ],
            ],
        ]);

        $foundation = $page->blocks()->where('label', 'Foundation of Passion')->sole();
        $foundationConfig = $foundation->config;
        $foundationConfig['media_id'] = $stockMedia->getKey();
        unset($foundationConfig['media_caption']);
        $foundation->forceFill(['config' => $foundationConfig])->save();

        $whoWeAre = $page->blocks()->where('label', 'Who We Are')->sole();
        $whoWeAreConfig = $whoWeAre->config;
        $whoWeAreConfig['heading'] = 'An editor rewrote this heading';
        $whoWeAreConfig['body'] = str_replace(
            '<blockquote><p>Exceeding today\'s blueprint is our passion.</p></blockquote>',
            '',
            (string) $whoWeAreConfig['body'],
        );
        $whoWeAreConfig['secondary_media_id'] = null;
        $whoWeAreConfig['secondary_media_caption'] = null;
        $whoWeAreConfig['drop_cap'] = false;
        $whoWeAreConfig['highlights'] = [];
        $whoWeAre->forceFill(['config' => $whoWeAreConfig])->save();

        $hero = $page->blocks()->where('block_type', 'hero')->sole();
        $heroConfig = $hero->config;
        $heroConfig['background_media_id'] = null;
        $hero->forceFill(['config' => $heroConfig])->save();

        $this->seedAboutPage();

        $blocks = $page->blocks()->orderBy('sort_order')->get();

        $this->assertSame(13, $blocks->count());
        $this->assertSame('about-timeline', $blocks->get(8)->block_type);
        $this->assertSame('Our Journey', $blocks->get(8)->label);
        $this->assertFalse($blocks->contains('block_type', 'statistics'));

        $foundation = $blocks->firstWhere('label', 'Foundation of Passion');
        $this->assertSame($mdMedia->getKey(), $foundation->config['media_id']);
        $this->assertSame('Mr Mohd Noor Ali — Founder & Managing Director', $foundation->config['media_caption']);

        $whoWeAre = $blocks->firstWhere('label', 'Who We Are');
        $this->assertSame('An editor rewrote this heading', $whoWeAre->config['heading']);
        $this->assertSame($whoWeAreMedia->getKey(), $whoWeAre->config['media_id']);
        $this->assertSame($heroMedia->getKey(), $whoWeAre->config['secondary_media_id']);
        $this->assertSame('Borak Mehnur — Banani, Dhaka', $whoWeAre->config['secondary_media_caption']);
        $this->assertTrue($whoWeAre->config['drop_cap']);
        $this->assertSame(['Residential', 'Commercial', 'Hospitality'], collect($whoWeAre->config['highlights'])->pluck('title')->all());
        $this->assertStringContainsString('blueprint is our passion', (string) $whoWeAre->config['body']);

        $hero = $blocks->firstWhere('block_type', 'hero');
        $this->assertSame($heroMedia->getKey(), $hero->config['background_media_id']);

        // The sync is itself idempotent: a third run changes nothing.
        $this->seedAboutPage();

        $this->assertSame(13, $page->blocks()->count());
        $this->assertSame(1, substr_count((string) $page->blocks()->where('label', 'Who We Are')->sole()->config['body'], 'blueprint is our passion'));
    }

    public function test_seeder_converts_the_seeded_vision_mission_editorial_into_two_panels(): void
    {
        $this->seedAboutPage();

        $visionImage = Media::factory()->public()->create(['title' => 'Editor vision photo']);
        $missionImage = Media::factory()->public()->create(['title' => 'Editor mission photo']);

        $page = Page::query()->where('slug', 'about-us')->sole();

        // Roll the section back to the editorial column the first
        // upgrade seeded, with the photographs an editor added to it.
        $page->blocks()->where('label', 'Vision and Mission')->sole()->forceFill([
            'block_type' => 'editorial',
            'config' => [
                'eyebrow' => 'Vision and Mission',
                'heading' => 'Built for life',
                'body' => '<h3>Vision</h3><p>Our vision for BORAK REAL ESTATE is to sustainably standout as a trend setter lifestyle developer brand in the country as well as across the globe with highest level of growth and reputation.</p><h3>Mission</h3><p>Our mission is to transform BORAK REAL ESTATE in to an aspired global standard real estate brand with a diversified product innovation including Apartments, Condominiums, Commercial Spaces, Shopping Malls, 5 Star Hotels, Lifestyle Resort, Township Development and many more. To become one of the most valuable companies, BORAK REAL ESTATE will adopt a strategy of business segmentation to create different business clusters functioning as different growth engines. These growth engines will grow and converge into a single entity known as “Borak\'s Blueprint”.</p>',
                'media_id' => $visionImage->getKey(),
                'secondary_media_id' => $missionImage->getKey(),
                'media_position' => 'right',
                'cta_label' => null,
                'cta_url' => null,
                'tone' => 'dark',
            ],
        ])->save();

        $this->seedAboutPage();

        $converted = $page->blocks()->where('label', 'Vision and Mission')->sole();

        $this->assertSame('about-feature-list', $converted->block_type);
        $this->assertSame('panels', $converted->config['presentation']);
        $this->assertSame(['Vision', 'Mission'], collect($converted->config['items'])->pluck('title')->all());
        $this->assertSame($visionImage->getKey(), $converted->config['items'][0]['image_media_id']);
        $this->assertSame($missionImage->getKey(), $converted->config['items'][1]['image_media_id']);
    }

    public function test_seeder_leaves_an_edited_vision_mission_editorial_alone(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        $page->blocks()->where('label', 'Vision and Mission')->sole()->forceFill([
            'block_type' => 'editorial',
            'config' => [
                'eyebrow' => 'Vision and Mission',
                'heading' => 'Built for life',
                'body' => '<p>An editor rewrote this section in their own words.</p>',
                'media_id' => null,
                'secondary_media_id' => null,
                'media_position' => 'right',
                'cta_label' => null,
                'cta_url' => null,
                'tone' => 'dark',
            ],
        ])->save();

        $this->seedAboutPage();

        $untouched = $page->blocks()->where('label', 'Vision and Mission')->sole();

        $this->assertSame('editorial', $untouched->block_type);
        $this->assertStringContainsString('in their own words', (string) $untouched->config['body']);
    }

    public function test_leader_message_block_hides_people_without_a_published_message(): void
    {
        $draft = Person::factory()->draft()->create([
            'name' => 'Draft Leader',
            'message' => 'A message that must stay hidden.',
        ]);
        $silent = Person::factory()->published()->create([
            'name' => 'Silent Leader',
            'message' => null,
        ]);
        $speaking = Person::factory()->published()->create([
            'name' => 'Speaking Leader',
            'position_title' => 'Chairperson',
            'message' => "A published message.\n\nWith a second paragraph.",
            'quote' => 'A published pull-quote.',
        ]);

        $page = $this->makeBlocksPage([
            ['type' => 'leader_message', 'config' => ['person_id' => $draft->id, 'photo_side' => 'left', 'anchor_id' => null]],
            ['type' => 'leader_message', 'config' => ['person_id' => $silent->id, 'photo_side' => 'left', 'anchor_id' => null]],
            ['type' => 'leader_message', 'config' => ['person_id' => $speaking->id, 'photo_side' => 'right', 'anchor_id' => 'message-test']],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSee('Draft Leader');
        $response->assertDontSee('A message that must stay hidden.');
        $response->assertDontSee('Silent Leader');
        $response->assertSee('Speaking Leader');
        $response->assertSee('Message from the Chairperson');
        $response->assertSee('A published pull-quote.');
        $response->assertSee('With a second paragraph.');
        $response->assertSee('id="message-test"', false);
    }

    public function test_feature_list_panels_presentation_never_renders_the_scroll_stage(): void
    {
        $items = [
            ['title' => 'One', 'description' => 'First.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
            ['title' => 'Two', 'description' => 'Second.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
            ['title' => 'Three', 'description' => 'Third.', 'image_media_id' => null, 'link_label' => null, 'link_url' => null],
        ];

        $panels = $this->makeBlocksPage([
            ['type' => 'feature_list', 'config' => ['eyebrow' => null, 'heading' => 'Panels heading', 'intro' => null, 'items' => $items, 'columns' => 3, 'presentation' => 'panels']],
        ]);

        $response = $this->get(route('pages.show', $panels->slug))->assertOk();
        $response->assertSee('Panels heading');
        $response->assertDontSee('wwd-stage', false);

        $stage = $this->makeBlocksPage([
            ['type' => 'feature_list', 'config' => ['eyebrow' => null, 'heading' => 'Stage heading', 'intro' => null, 'items' => $items, 'columns' => 3, 'presentation' => 'stage']],
        ]);

        $this->get(route('pages.show', $stage->slug))
            ->assertOk()
            ->assertSee('wwd-stage', false);
    }

    /**
     * Regression test for the failure reported 2026-11-26: opening the
     * seeded About page in the Filament editor and touching the Company
     * Charter block's rich text threw Livewire's
     * MaxNestingDepthExceededException. The blocks builder wraps the
     * RichEditor's TipTap JSON in data.blocks.{id}.data, so the text node
     * inside a list item sits ~13 dot-segments deep — past Livewire's
     * default payload limit of 10. config/livewire.php raises the limit
     * to 20; this test performs the same deep updates the browser sends.
     */
    public function test_about_page_editor_accepts_deeply_nested_rich_text_updates(): void
    {
        $this->assertGreaterThanOrEqual(20, (int) config('livewire.payload.max_nesting_depth'));

        $this->seedAccessControl();
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->firstOrFail();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $blockKey = array_key_first($component->get('data.blocks'));
        $this->assertNotNull($blockKey);
        $body = "data.blocks.{$blockKey}.data.body";

        $component
            // The editor replaces the field's HTML with its TipTap
            // document JSON: a bullet list holding one list item.
            ->set($body, [
                'type' => 'doc',
                'content' => [[
                    'type' => 'bulletList',
                    'content' => [[
                        'type' => 'listItem',
                        'content' => [[
                            'type' => 'paragraph',
                            'content' => [['type' => 'text', 'text' => 'Integrity']],
                        ]],
                    ]],
                ]],
            ])
            // The reported failure's exact path shape (11 segments)…
            ->set("{$body}.content.3.content.0.content.0", ['type' => 'paragraph'])
            // …and the text node inside a list item's paragraph (13).
            ->set("{$body}.content.0.content.0.content.0.content.0", [
                'type' => 'text',
                'text' => 'Integrity',
            ])
            ->assertHasNoErrors();
    }

    /**
     * @param  array<int, array{type: string, config: array<string, mixed>}>  $specs
     */
    private function makeBlocksPage(array $specs): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        foreach (array_values($specs) as $index => $spec) {
            PageBlock::query()->create([
                'page_id' => $page->id,
                'block_type' => $spec['type'],
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $spec['config'],
                'is_enabled' => true,
            ]);
        }

        return $page->refresh();
    }
}
