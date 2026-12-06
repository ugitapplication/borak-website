<?php

namespace Tests\Feature\Blocks;

use App\Models\Page;
use App\Support\Blocks\Types\LandmarksBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandmarksSectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeLandmarksPage(array $config): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        $page->blocks()->create([
            'block_type' => 'landmarks',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => $config,
            'label' => 'Landmarks',
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    public function test_renders_both_default_landmarks_westin_first(): void
    {
        $page = $this->makeLandmarksPage([
            'landmarks' => LandmarksBlock::defaultLandmarks(),
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeInOrder(['The Westin Dhaka', 'Unique Trade Centre'], false);
        $response->assertSeeText('Hospitality');
        $response->assertSeeText('Commercial');
        $response->assertSeeText('Five-star hotel');
        $response->assertSeeText('23');
        $response->assertSeeText('20');
        $response->assertSee('bg-era-sky', false);
        $response->assertSee('landmarks-era__title', false);
    }

    public function test_slider_markup_and_counter(): void
    {
        $page = $this->makeLandmarksPage([
            'landmarks' => LandmarksBlock::defaultLandmarks(),
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSee('data-landmarks-slide="0"', false);
        $response->assertSee('data-landmarks-slide="1"', false);
        $response->assertSee('data-landmarks-prev', false);
        $response->assertSee('data-landmarks-next', false);
        $response->assertSee('data-landmarks-index', false);
        $response->assertSee('/ 02', false);
    }

    public function test_no_button_when_no_link_is_set(): void
    {
        // The defaults carry no button at all — and a landmark with a
        // label but no URL (or a URL but no label) must not render one
        // either: never a dead link.
        $landmarks = LandmarksBlock::defaultLandmarks();
        $landmarks[0]['button_label'] = 'Explore the Westin Dhaka';
        $landmarks[1]['button_url'] = '/projects/the-westin-dhaka';

        $page = $this->makeLandmarksPage(['landmarks' => $landmarks]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSee('landmarks-era__button', false);
        $response->assertDontSee('Explore the Westin Dhaka');
    }

    public function test_button_renders_when_label_and_url_are_set(): void
    {
        $landmarks = LandmarksBlock::defaultLandmarks();
        $landmarks[0]['button_label'] = 'Explore the Westin Dhaka';
        $landmarks[0]['button_url'] = '/projects/the-westin-dhaka';

        $page = $this->makeLandmarksPage(['landmarks' => $landmarks]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSee('landmarks-era__button', false);
        $response->assertSee('Explore the Westin Dhaka', false);
        $response->assertSee('/projects/the-westin-dhaka', false);
    }

    public function test_renders_nothing_when_the_repeater_is_empty(): void
    {
        $page = $this->makeLandmarksPage(['landmarks' => []]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSee('landmarks-era__slide', false);
        $response->assertDontSeeText('The Westin Dhaka');
        $response->assertDontSeeText('Unique Trade Centre');
    }

    public function test_single_landmark_hides_the_pager(): void
    {
        $page = $this->makeLandmarksPage([
            'landmarks' => [LandmarksBlock::defaultLandmarks()[0]],
        ]);

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('The Westin Dhaka');
        $response->assertSee('data-landmarks-slide="0"', false);
        // The inline slider script still mentions the pager hooks by
        // name, so assert the rendered buttons/counter are absent —
        // not the bare attribute strings.
        $response->assertDontSee('aria-label="Previous landmark"', false);
        $response->assertDontSee('aria-label="Next landmark"', false);
        $response->assertDontSee('<span data-landmarks-index>', false);
    }
}
