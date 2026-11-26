<?php

namespace Tests\Feature\Blocks;

use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Blocks\Block;
use App\Support\Blocks\BlockRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CompanyIntroBlockTest extends TestCase
{
    use RefreshDatabase;

    private function block(string $type): Block
    {
        return app(BlockRegistry::class)->get($type);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function makeIntroPage(array $config): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'company_intro',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => $config,
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function introConfig(?int $mediaId = null, ?int $secondaryMediaId = null): array
    {
        return [
            'eyebrow' => 'Who we are',
            'heading' => 'Building Dhaka since 1991.',
            'body' => '<p>BORAK was incorporated on 18 August 1991.</p>',
            'media_id' => $mediaId,
            'secondary_media_id' => $secondaryMediaId,
            'image_label' => 'Est. 1991 · Dhaka',
            'image_caption' => 'Illustrative study',
            'image_note' => 'Illustrative imagery · Not a specific Borak development',
            'statement' => 'It exemplifies innovation, integrity, quality, performance, perfection and service above all.',
            'primary_cta_label' => 'Read our story',
            'primary_cta_url' => '/company',
            'secondary_cta_label' => 'Speak with our team',
            'secondary_cta_url' => '/contact',
        ];
    }

    public function test_company_intro_renders_both_images_with_the_second_overlapping(): void
    {
        $main = Media::factory()->public()->create();
        $secondary = Media::factory()->public()->create();

        $page = $this->makeIntroPage($this->introConfig($main->id, $secondary->id));

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Building Dhaka since 1991.')
            ->assertSeeText('Est. 1991 · Dhaka')
            ->assertSeeText('Read our story')
            ->assertSeeText('Speak with our team')
            ->assertSee('intro-media__overlap')
            ->assertSee('lg:grid-cols-[44%_48%]')
            ->assertSee('lg:max-w-[480px]')
            ->assertSee('lg:w-[180px]')
            ->assertSee('lg:aspect-[4/5]');
    }

    public function test_company_intro_renders_a_single_image_when_the_second_is_empty(): void
    {
        $main = Media::factory()->public()->create();

        $page = $this->makeIntroPage($this->introConfig($main->id, null));

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('intro-media')
            ->assertDontSee('intro-media__overlap');
    }

    public function test_company_intro_renders_text_only_without_images(): void
    {
        $page = $this->makeIntroPage($this->introConfig());

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSeeText('Building Dhaka since 1991.')
            ->assertSeeText('BORAK was incorporated on 18 August 1991.')
            ->assertDontSee('intro-media');
    }

    public function test_company_intro_ignores_a_secondary_image_without_a_main_image(): void
    {
        $secondary = Media::factory()->public()->create();

        $page = $this->makeIntroPage($this->introConfig(null, $secondary->id));

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSee('intro-media__overlap')
            ->assertDontSee('intro-media');
    }

    public function test_company_intro_accepts_the_seeded_defaults(): void
    {
        $block = $this->block('company_intro');

        $validated = $block->validatedConfig($block->defaultConfig());

        $this->assertSame('Building Dhaka since 1991.', $validated['heading']);
        $this->assertSame('/company', $validated['primary_cta_url']);
        $this->assertSame('Est. 1991 · Dhaka', $validated['image_label']);
        $this->assertSame('Illustrative study', $validated['image_caption']);
        $this->assertSame('Illustrative imagery · Not a specific Borak development', $validated['image_note']);
        $this->assertSame('It exemplifies innovation, integrity, quality, performance, perfection and service above all.', $validated['statement']);
    }

    public function test_company_intro_renders_the_label_as_an_overlay_chip_on_the_image(): void
    {
        $main = Media::factory()->public()->create();

        $page = $this->makeIntroPage($this->introConfig($main->id, null));

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('intro-media__label')
            ->assertSeeText('Est. 1991 · Dhaka')
            ->assertSee('intro-media__rule');
    }

    public function test_company_intro_hides_the_label_chip_when_the_label_is_empty(): void
    {
        $main = Media::factory()->public()->create();
        $config = $this->introConfig($main->id, null);
        $config['image_label'] = null;

        $page = $this->makeIntroPage($config);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('intro-media')
            ->assertDontSee('intro-media__label');
    }

    public function test_company_intro_renders_caption_note_and_statement_when_set(): void
    {
        $main = Media::factory()->public()->create();

        $page = $this->makeIntroPage($this->introConfig($main->id, null));

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('intro-media__caption')
            ->assertSeeText('Illustrative study')
            ->assertSee('intro-media__note')
            ->assertSeeText('Illustrative imagery · Not a specific Borak development')
            ->assertSee('intro-statement')
            ->assertSeeText('It exemplifies innovation, integrity, quality, performance, perfection and service above all.')
            ->assertSee('intro-eyebrow')
            ->assertSeeText('Who we are')
            ->assertDontSee('· 01');
    }

    public function test_company_intro_truncates_body_with_read_more_when_toggle_is_on(): void
    {
        $config = $this->introConfig();
        $config['truncate_body'] = true;
        $config['body'] = '<p>BORAK was incorporated on 18 August 1991 and began commercial operations in 1996.</p><p>On 28 August 2010 the company became a public limited company.</p><p>The company’s head office is at Unique Trade Centre, The Westin Dhaka.</p>';

        $page = $this->makeIntroPage($config);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('intro-body--truncated')
            ->assertSee('data-truncate')
            ->assertSee('data-read-more')
            ->assertSee('Read more')
            ->assertSee('aria-expanded="false"', false)
            ->assertSeeText('BORAK was incorporated on 18 August 1991 and began commercial operations in 1996.')
            ->assertSeeText('The company’s head office is at Unique Trade Centre, The Westin Dhaka.');
    }

    public function test_company_intro_shows_the_full_body_without_read_more_when_toggle_is_off(): void
    {
        $page = $this->makeIntroPage($this->introConfig());

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSee('intro-body--truncated')
            ->assertDontSee('data-truncate')
            ->assertDontSee('data-read-more')
            ->assertDontSee('Read more');
    }

    public function test_company_intro_truncate_toggle_defaults_to_off_and_validates(): void
    {
        $block = $this->block('company_intro');

        $validated = $block->validatedConfig($block->defaultConfig());

        $this->assertFalse($validated['truncate_body']);

        $config = $this->introConfig();
        $config['truncate_body'] = true;

        $validated = $block->validatedConfig($config);

        $this->assertTrue($validated['truncate_body']);

        $config['truncate_body'] = 'yes';

        try {
            $block->validatedConfig($config);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(Block::VALIDATION_KEY, $exception->errors());

            return;
        }

        $this->fail('Expected the company intro configuration to be rejected.');
    }

    public function test_company_intro_short_preview_applies_on_mobile_only(): void
    {
        $css = file_get_contents(resource_path('css/design-system/motion.css'));

        $this->assertNotFalse($css);

        $media = strpos($css, '@media (max-width: 767px)');
        $clamp = strpos($css, 'html.js .intro-body--truncated {');
        $button = strpos($css, 'html.js .intro-read-more {');

        $this->assertNotFalse($media, 'Expected a mobile-only media query for the short preview.');
        $this->assertNotFalse($clamp);
        $this->assertNotFalse($button);
        $this->assertGreaterThan($media, $clamp, 'Expected the body clamp to sit inside the mobile media query.');
        $this->assertGreaterThan($media, $button, 'Expected the Read more button to sit inside the mobile media query.');
    }

    public function test_company_intro_hides_caption_note_and_statement_when_empty(): void
    {
        $main = Media::factory()->public()->create();
        $config = $this->introConfig($main->id, null);
        $config['image_caption'] = null;
        $config['image_note'] = null;
        $config['statement'] = null;

        $page = $this->makeIntroPage($config);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSee('intro-media__caption')
            ->assertDontSee('intro-media__note')
            ->assertDontSee('intro-statement');
    }

    public function test_company_intro_requires_a_heading(): void
    {
        $config = $this->introConfig();
        $config['heading'] = '';

        try {
            $this->block('company_intro')->validatedConfig($config);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(Block::VALIDATION_KEY, $exception->errors());

            return;
        }

        $this->fail('Expected the company intro configuration to be rejected.');
    }

    public function test_company_intro_rejects_a_lone_call_to_action_half_pair(): void
    {
        $config = $this->introConfig();
        $config['primary_cta_url'] = null;

        try {
            $this->block('company_intro')->validatedConfig($config);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(Block::VALIDATION_KEY, $exception->errors());

            return;
        }

        $this->fail('Expected the company intro configuration to be rejected.');
    }
}
