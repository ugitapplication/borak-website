<?php

namespace Tests\Feature\Company;

use App\Models\Committee;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Person;
use App\Models\Project;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardOfDirectorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_slugs_are_generated_from_the_name_and_stay_unique(): void
    {
        $first = Person::factory()->published()->create(['name' => 'Ayesha Rahman']);
        $second = Person::factory()->published()->create(['name' => 'Ayesha Rahman']);

        $this->assertSame('ayesha-rahman', $first->slug);
        $this->assertSame('ayesha-rahman-2', $second->slug);
    }

    public function test_slug_is_not_regenerated_when_the_name_changes(): void
    {
        $person = Person::factory()->published()->create(['name' => 'Ayesha Rahman']);

        $person->update(['name' => 'Ayesha Rahman Chowdhury']);

        $this->assertSame('ayesha-rahman', $person->fresh()->slug);
    }

    public function test_detail_page_renders_a_published_director_with_committees(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Independent Director',
            'appointed_on' => '2021-03-12',
            'bio' => 'A verified biography with enough words to render on the detail page.',
            'other_appointments' => "Director, Unique Group\nDirector, Borak Real Estate Ltd.",
        ]);

        Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'chair_person_id' => $person->getKey(),
        ])->members()->attach($person->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);

        $member = Committee::factory()->published()->create([
            'name' => 'Risk Committee',
        ]);
        $member->members()->attach($person->getKey(), ['role' => 'Member', 'display_order' => 1]);

        $response = $this->get('/company/leadership/'.$person->slug)->assertOk();

        $response->assertSee('Ayesha Rahman');
        $response->assertSee('Independent Director');
        $response->assertSee('12 March 2021');
        $response->assertSee('Audit Committee');
        $response->assertSee('Risk Committee');
        $response->assertSee('Chairperson');
        $response->assertSee('Member');
        $response->assertSee('Roles & memberships');
        $response->assertSee('Board of Directors');
        $response->assertSee('Director, Unique Group');
        $response->assertSee('Director, Borak Real Estate Ltd.');
        $response->assertDontSee('Chairperson, Audit Committee');
        $response->assertSee('Biography');
        $response->assertSee('A verified biography with enough words to render on the detail page.');
        $response->assertDontSee('Skills &amp; experience');
        $response->assertDontSee('<dt>Category</dt>', false);
        $response->assertDontSee('<dt>Role</dt>', false);
        $response->assertSee('"@type":"Person"', false);
        $response->assertSee('"jobTitle":"Independent Director"', false);
        $response->assertSee('<link rel="canonical" href="'.$person->publicUrl().'">', false);
        $response->assertSee('<title>Ayesha Rahman — Independent Director</title>', false);
        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_detail_page_404s_for_a_draft_person_and_an_unknown_slug(): void
    {
        $draft = Person::factory()->draft()->create(['name' => 'Draft Director']);

        $this->get('/company/leadership/'.$draft->slug)->assertNotFound();
        $this->get('/company/leadership/no-such-director')->assertNotFound();
    }

    public function test_leadership_page_shows_the_board_and_skips_an_empty_executive_section(): void
    {
        Person::factory()->published()->board()->create(['name' => 'Board Person']);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSee('id="board-of-directors"', false);
        $response->assertSee('Board Person');
        $response->assertDontSee('id="executive-leadership"', false);
        $response->assertDontSee('Executive Leadership');
    }

    public function test_leadership_page_shows_both_sections_when_executives_exist(): void
    {
        Person::factory()->published()->board()->create(['name' => 'Board Person']);
        Person::factory()->published()->executive()->create(['name' => 'Executive Person']);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSeeInOrder([
            'Board of Directors',
            'Board Person',
            'Executive Leadership',
            'Executive Person',
        ]);
        $response->assertSee('id="executive-leadership"', false);
    }

    public function test_leadership_page_has_no_governance_strip_or_messages_section(): void
    {
        Person::factory()->published()->board()->create([
            'name' => 'Board Person',
            'position_title' => 'Chairperson',
            'message' => '<p>A personal message.</p>',
        ]);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertSee('data-word-reveal', false);
        $response->assertSee('Leadership');
        $response->assertDontSee('BOARD COMPOSITION');
        $response->assertDontSee('Corporate Governance');
        $response->assertDontSee('Annual reports');
        $response->assertDontSee('Messages from our leadership');
        $response->assertDontSee('A personal message.');
    }

    public function test_cards_link_to_the_detail_page(): void
    {
        $person = Person::factory()->published()->board()->create(['name' => 'Linked Person']);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('<a class="person-card" href="'.$person->publicUrl().'"', false);
    }

    public function test_board_of_directors_address_redirects_to_the_leadership_page(): void
    {
        $response = $this->get('/company/board-of-directors');

        $response->assertStatus(301);
        $this->assertSame(
            '/company/leadership#board-of-directors',
            $response->getTargetUrl(),
        );
    }

    public function test_detail_page_renders_biography_and_message_as_rich_text(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Independent Director',
            'bio' => '<p>First <strong>bold</strong> paragraph.</p><p>Second paragraph.</p>',
            'message' => '<p>A <em>personal</em> message.</p>',
        ]);

        $response = $this->get('/company/leadership/'.$person->slug)->assertOk();

        $response->assertSee('Biography');
        $response->assertSee('<strong>bold</strong>', false);
        $response->assertSee('Message');
        $response->assertSee('<em>personal</em>', false);
        $response->assertDontSee('&lt;strong&gt;', false);
        $response->assertDontSee('&lt;em&gt;', false);
        $response->assertDontSee('Skills &amp; experience');
    }

    public function test_detail_page_renders_a_legacy_plain_text_biography_as_paragraphs(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Plain Person',
            'position_title' => 'Director',
            'bio' => "First paragraph.\n\nSecond paragraph.",
        ]);

        $response = $this->get('/company/leadership/'.$person->slug)->assertOk();

        $response->assertSee('<p>First paragraph.</p>', false);
        $response->assertSee('<p>Second paragraph.</p>', false);
    }

    public function test_card_shows_the_admin_entered_designation_and_no_derived_tag(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Chair Person',
            'position_title' => 'Director',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'chair_person_id' => $person->getKey(),
        ]);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('Chair Person')
            ->assertSee('Director')
            ->assertDontSee('Chair, Audit Committee')
            ->assertDontSee('Chairperson, Audit Committee')
            ->assertDontSee('Independent Director');
    }

    public function test_leadership_hero_uses_the_cover_of_a_featured_published_project(): void
    {
        Person::factory()->published()->board()->create(['name' => 'Board Person']);

        $project = Project::factory()->published()->create(['is_featured' => true]);
        $media = Media::factory()->public()->create(['path' => 'media/originals/hero-cover.jpg']);

        MediaReference::query()->create([
            'media_id' => $media->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('/storage/media/variants/medium/'.$media->uuid.'.jpg', false)
            ->assertSee('data-reveal', false);
    }

    public function test_leadership_hero_falls_back_to_the_gradient_when_no_cover_exists(): void
    {
        Person::factory()->published()->board()->create(['name' => 'Board Person']);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('data-word-reveal', false)
            ->assertSee('Leadership')
            ->assertSee('data-reveal', false)
            ->assertDontSee('/storage/media/variants/medium/', false);
    }

    public function test_detail_page_shows_view_message_pdf_button_when_a_public_pdf_is_attached(): void
    {
        $document = Media::factory()->document()->public()->create(['title' => 'Test Message PDF']);

        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Chairperson',
            'message' => '<p>A personal message.</p>',
            'message_document_media_id' => $document->getKey(),
        ]);

        $url = app(MediaUrlResolver::class)->url($document, 'original');

        $this->get('/company/leadership/'.$person->slug)
            ->assertOk()
            ->assertSee('View Message PDF')
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('target="_blank"', false);
    }

    public function test_detail_page_shows_no_message_pdf_button_without_an_attached_pdf(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Chairperson',
            'message' => '<p>A personal message.</p>',
        ]);

        $this->get('/company/leadership/'.$person->slug)
            ->assertOk()
            ->assertSee('Message')
            ->assertDontSee('View Message PDF');
    }

    public function test_detail_page_shows_message_pdf_button_even_without_message_text(): void
    {
        $document = Media::factory()->document()->public()->create(['title' => 'Test Message PDF']);

        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Chairperson',
            'message' => null,
            'message_document_media_id' => $document->getKey(),
        ]);

        $this->get('/company/leadership/'.$person->slug)
            ->assertOk()
            ->assertSee('Message')
            ->assertSee('View Message PDF');
    }

    public function test_detail_page_shows_no_message_pdf_button_for_a_private_or_non_pdf_document(): void
    {
        $private = Media::factory()->document()->create(['title' => 'Private Message PDF']);
        $image = Media::factory()->public()->create(['title' => 'Not A Document']);

        $withPrivate = Person::factory()->published()->board()->create([
            'name' => 'Private Person',
            'position_title' => 'Director',
            'message' => '<p>A personal message.</p>',
            'message_document_media_id' => $private->getKey(),
        ]);

        $withImage = Person::factory()->published()->board()->create([
            'name' => 'Image Person',
            'position_title' => 'Director',
            'message' => '<p>A personal message.</p>',
            'message_document_media_id' => $image->getKey(),
        ]);

        $this->get('/company/leadership/'.$withPrivate->slug)
            ->assertOk()
            ->assertDontSee('View Message PDF');

        $this->get('/company/leadership/'.$withImage->slug)
            ->assertOk()
            ->assertDontSee('View Message PDF');
    }

    public function test_leadership_hero_rises_word_by_word_and_cards_stagger(): void
    {
        Person::factory()->published()->board()->create(['name' => 'Board Person']);

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('data-header-theme="dark"', false)
            ->assertSee('data-word-reveal', false)
            ->assertSee('word-mask__inner', false)
            ->assertSee('--reveal-delay: 0ms', false);
    }

    public function test_leadership_section_containers_carry_no_reveal_so_tall_sections_stay_visible(): void
    {
        // A data-reveal container taller than the observer can ever reveal
        // (threshold 0.15 needs 15% of it visible at once) stays at
        // opacity 0 forever on mobile, hiding every card inside it.
        // The heading and cards reveal individually; the container must not.
        Person::factory()->published()->board()->create(['name' => 'Board Person']);
        Person::factory()->published()->executive()->create(['name' => 'Executive Person']);

        $response = $this->get('/company/leadership')->assertOk();

        $response->assertDontSee('<div class="site-container" data-reveal>', false);
        $this->assertMatchesRegularExpression(
            '/class="person-card"[^>]*data-reveal/',
            $response->getContent()
        );
    }

    public function test_detail_page_pager_links_to_the_neighbours_in_team_order(): void
    {
        $first = Person::factory()->published()->board()->create([
            'name' => 'First Director',
            'display_order' => 10,
            'bio' => null,
            'message' => null,
        ]);
        $middle = Person::factory()->published()->board()->create([
            'name' => 'Middle Director',
            'display_order' => 20,
            'bio' => null,
            'message' => null,
        ]);
        $last = Person::factory()->published()->board()->create([
            'name' => 'Last Director',
            'display_order' => 30,
            'bio' => null,
            'message' => null,
        ]);

        $response = $this->get('/company/leadership/'.$middle->slug)->assertOk();

        $response->assertSee('Previous');
        $response->assertSee('Next');
        $response->assertSeeInOrder([$first->publicUrl(), $last->publicUrl()]);
        $response->assertSee('href="'.$first->publicUrl().'"', false);
        $response->assertSee('href="'.$last->publicUrl().'"', false);

        // The first person has a next neighbour but no previous one.
        $this->get('/company/leadership/'.$first->slug)
            ->assertOk()
            ->assertDontSee('Previous')
            ->assertSee('Next');
    }

    public function test_detail_page_pager_is_absent_for_a_single_person_team(): void
    {
        $only = Person::factory()->published()->board()->create([
            'name' => 'Only Director',
            'bio' => null,
            'message' => null,
        ]);

        $this->get('/company/leadership/'.$only->slug)
            ->assertOk()
            ->assertDontSee('Previous')
            ->assertDontSee('Next')
            ->assertDontSee('director-pager', false);
    }

    public function test_detail_page_hides_biography_and_message_sections_when_empty(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Quiet Director',
            'bio' => null,
            'message' => null,
            'quote' => null,
        ]);

        $this->get('/company/leadership/'.$person->slug)
            ->assertOk()
            ->assertDontSee('Biography')
            ->assertDontSee('Message')
            ->assertDontSee('View Message PDF');

        // A stored "<p></p>" is not a biography either: the section
        // stays hidden when the bio carries no visible text.
        $emptyBio = Person::factory()->published()->board()->create([
            'name' => 'Empty Bio Director',
            'bio' => '<p></p>',
            'message' => null,
            'quote' => null,
        ]);

        $this->get('/company/leadership/'.$emptyBio->slug)
            ->assertOk()
            ->assertDontSee('Biography')
            ->assertDontSee('Message');
    }

    public function test_detail_page_falls_back_to_a_monogram_without_a_photo(): void
    {
        $person = Person::factory()->published()->board()->create([
            'name' => 'Ayesha Rahman',
            'bio' => null,
            'message' => null,
        ]);

        $this->get('/company/leadership/'.$person->slug)
            ->assertOk()
            ->assertSee('>AR<', false);
    }

    public function test_detail_page_renders_the_stored_message_and_quote_verbatim(): void
    {
        // The stored Chairperson message carries the "DO GOOD AND DO
        // WELL" sentence and the quote carries the phrase too. That is
        // the company's data decision: the detail page renders both
        // verbatim and never filters them (unlike the About page).
        $person = Person::factory()->published()->board()->create([
            'name' => 'Salina Ali',
            'position_title' => 'Chairperson',
            'bio' => null,
            'message' => '<p>Following our philosophy of \'DO GOOD AND DO WELL\', we build for life.</p>',
            'quote' => 'Do good and do well, in everything we build.',
        ]);

        $response = $this->get('/company/leadership/'.$person->slug)->assertOk();

        $response->assertSee('DO GOOD AND DO WELL');
        $response->assertSee('Do good and do well, in everything we build.');
    }
}
