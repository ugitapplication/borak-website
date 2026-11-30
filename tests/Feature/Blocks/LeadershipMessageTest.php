<?php

namespace Tests\Feature\Blocks;

use App\Models\LeadershipGroup;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadershipMessageTest extends TestCase
{
    use RefreshDatabase;

    private function makeLeadershipPage(int $limit = 12): Page
    {
        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PageBlock::query()->create([
            'page_id' => $page->id,
            'block_type' => 'leadership_grid',
            'sort_order' => 0,
            'schema_version' => 1,
            'config' => [
                'eyebrow' => 'Leadership',
                'heading' => 'The people steering the company',
                'intro' => null,
                'type' => 'all',
                'limit' => $limit,
                'show_link' => true,
            ],
            'is_enabled' => true,
        ]);

        return $page->refresh();
    }

    private function leader(array $attributes = []): Person
    {
        return Person::factory()->published()->create(array_merge([
            'quote' => 'We build homes worthy of the families who trust us.',
            'message' => "First paragraph of the message.\n\nSecond paragraph of the message.",
        ], $attributes));
    }

    public function test_a_single_leader_renders_the_grand_spread_with_a_message_dialog(): void
    {
        $person = $this->leader(['position_title' => 'Chairperson', 'display_order' => 0]);
        $page = $this->makeLeadershipPage();

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Message from the Chairperson');
        $response->assertSeeText('We build homes worthy of the families who trust us.');
        $response->assertSeeText('First paragraph of the message.');
        $response->assertSee('leader-message-'.$person->id, false);
        $response->assertSee('leader-dialog', false);
        $response->assertSeeText('Second paragraph of the message.');
        // The single-leader spread gives the portrait the wider column.
        $response->assertSee('lg:col-span-5', false);
    }

    public function test_two_leaders_render_alternating_rows(): void
    {
        $this->leader(['position_title' => 'Chairperson', 'display_order' => 0]);
        $this->leader(['position_title' => 'Managing Director', 'display_order' => 1]);
        $page = $this->makeLeadershipPage();

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertSeeText('Message from the Chairperson');
        $response->assertSeeText('Message from the Managing Director');
        // Only the second row flips its portrait to the right; the
        // first leader always stands at the left.
        $this->assertSame(1, substr_count($response->getContent(), 'lg:order-2'));
        $response->assertSee('lg:col-span-4', false);
    }

    public function test_a_leader_without_a_message_shows_no_dialog(): void
    {
        $this->leader(['message' => null, 'quote' => null]);
        $page = $this->makeLeadershipPage();

        $response = $this->get(route('pages.show', $page->slug))->assertOk();

        $response->assertDontSee('data-message-open="', false);
        $response->assertDontSee('<dialog', false);
    }

    public function test_the_director_detail_page_carries_the_full_message(): void
    {
        $person = $this->leader(['position_title' => 'Chairperson']);
        $person->groups()->attach(LeadershipGroup::board()->getKey(), [
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]);

        // The leadership index no longer carries messages — they live on
        // the homepage, the About page, and the director's own page.
        $this->get(route('company.leadership'))
            ->assertOk()
            ->assertSee('Chairperson')
            ->assertDontSee('First paragraph of the message.');

        $response = $this->get('/company/leadership/'.$person->slug)->assertOk();

        $response->assertSeeText('First paragraph of the message.');
        $response->assertSeeText('Second paragraph of the message.');
    }

    public function test_message_paragraphs_split_on_blank_lines(): void
    {
        $person = new Person(['message' => "One.\n\nTwo.\n\n\nThree."]);

        $this->assertSame(['One.', 'Two.', 'Three.'], $person->messageParagraphs());
    }
}
