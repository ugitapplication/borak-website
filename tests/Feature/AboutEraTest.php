<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Person;
use Database\Seeders\AboutPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The About page (`/about-us`) rebuilt in the ERA design language:
 * all 13 sections in the seeder's order, the verified logo statement
 * verbatim, the scroll-linked Journey line — and the unverified
 * "Do good and do well" line omitted from the Chairperson's message
 * and quote (the stored People record is never rewritten here; the
 * data fix itself is the company's call).
 */
class AboutEraTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Run the About seeder with every photograph download failing, the
     * graceful path: sections seed without images instead of failing.
     */
    private function seedAboutPage(): void
    {
        Http::fake(['*' => Http::response('Not found', 404)]);

        $this->seed(AboutPageSeeder::class);
    }

    public function test_about_page_renders_all_thirteen_sections_in_order(): void
    {
        $this->seedAboutPage();

        $response = $this->get('/about-us')->assertOk();

        // The blocks template gives the page no article header: the hero
        // is the page's single main heading.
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
            'Explore projects',
        ]);

        // The ERA treatments are in the markup: the Journey list is
        // scroll-linked, the Values band is dark with numbered panels,
        // and the leader sections carry their anchors.
        $response->assertSee('data-journey', false);
        $response->assertSee('journey-track__fill', false);
        $response->assertSee('id="core-values"', false);
        $response->assertSee('id="vision-mission"', false);
        $response->assertSee('id="company-charter"', false);
        $response->assertSee('id="message-chairperson"', false);
        $response->assertSee('id="message-md"', false);
    }

    public function test_about_page_uses_the_about_era_block_types(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        $this->assertSame(
            ['hero', 'about-editorial', 'about-editorial', 'about-editorial', 'about-feature-list', 'about-feature-list', 'about-editorial', 'about-editorial', 'about-timeline', 'about-editorial', 'about-leader-message', 'about-leader-message', 'cta'],
            $page->blocks()->orderBy('sort_order')->pluck('block_type')->all(),
        );

        $values = $page->blocks()->where('label', 'Our Values')->sole();
        $this->assertSame('dark', $values->config['tone']);

        $visionMission = $page->blocks()->where('label', 'Vision and Mission')->sole();
        $this->assertSame('default', $visionMission->config['tone']);
    }

    public function test_logo_statement_renders_verbatim(): void
    {
        $this->seedAboutPage();

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('The name “Borak Real Estate” calls to mind all that is positive in business and in life.', false)
            ->assertSee('blue &amp; black color has been chosen from our group essence', false)
            ->assertSee('embeds a sense of pride, unity and belonging in all of us', false);
    }

    public function test_do_good_line_is_omitted_from_the_chairperson_message(): void
    {
        $this->seedAboutPage();

        $response = $this->get('/about-us')->assertOk();

        $response->assertDontSee('Do good');
        $response->assertDontSee('DO GOOD');

        // The Chairperson's other two paragraphs still render, and the
        // Managing Director's verified quote is untouched.
        $response->assertSee('redefine the Real Estate landscape of Bangladesh');
        $response->assertSee('sustainable practices, modern designs, and customer satisfaction');
        $response->assertSee('Real estate is more than just constructing buildings');
        $response->assertSee('enhancing lives and creating lasting value');
    }

    public function test_single_paragraph_message_keeps_its_other_sentences(): void
    {
        $this->seedAboutPage();

        // Older records store the whole message in one <p> (no paragraph
        // breaks): dropping the paragraph would erase the entire message.
        // Only the sentence carrying the phrase must go.
        $chairperson = Person::query()->where('name', 'Mrs Salina Ali')->sole();
        $chairperson->forceFill(['message' => '<p>Borak Real Estate has always aimed to redefine the Real Estate landscape of Bangladesh through quality, innovation, and integrity. As we grow, our focus remains on sustainable practices, modern designs, and customer satisfaction. Following our philosophy of \'DO GOOD AND DO WELL\', we are committed to using our capabilities to support the nation\'s growth and progress.</p>'])->save();

        $response = $this->get('/about-us')->assertOk();

        $response->assertSee('Message from the Chairperson');
        $response->assertSee('Mrs Salina Ali');
        $response->assertSee('redefine the Real Estate landscape of Bangladesh');
        $response->assertSee('sustainable practices, modern designs, and customer satisfaction');
        $response->assertDontSee('Do good');
        $response->assertDontSee('DO GOOD');
    }

    public function test_journey_timeline_renders_with_scroll_linked_progress_line(): void
    {
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();
        $journey = $page->blocks()->where('block_type', 'about-timeline')->sole();

        $this->assertSame(
            ['1982', '1991', '1996', '2010'],
            collect($journey->config['items'])->pluck('year')->all(),
        );

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('data-journey', false)
            ->assertSee('journey-track__fill', false)
            ->assertSee('1982')
            ->assertSee('1991')
            ->assertSee('1996')
            ->assertSee('2010')
            ->assertSee('The Unique Group begins')
            ->assertSee('Public limited company');
    }

    public function test_values_panels_are_numbered(): void
    {
        $this->seedAboutPage();

        $response = $this->get('/about-us')->assertOk();

        foreach (['01', '02', '03', '04', '05', '06', '07'] as $number) {
            $response->assertSee('>'.$number.'<', false);
        }

        $response->assertSee('Attitude');
        $response->assertSee('Innovation');
        $response->assertSee('Quality');
        $response->assertSee('Integrity');
        $response->assertSee('Safety');
        $response->assertSee('Ensure');
        $response->assertSee('CSR');
    }

    public function test_seeder_is_idempotent_with_about_types(): void
    {
        $this->seedAboutPage();
        $this->seedAboutPage();

        $page = Page::query()->where('slug', 'about-us')->sole();

        $this->assertSame(13, $page->blocks()->count());
        $this->assertSame(2, Person::query()->count());
    }
}
