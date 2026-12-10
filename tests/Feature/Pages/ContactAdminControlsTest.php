<?php

namespace Tests\Feature\Pages;

use App\Enums\OfficeType;
use App\Filament\Pages\ManageSettings;
use App\Models\Media;
use App\Models\Office;
use App\Models\SiteSetting;
use App\Support\Pages\ContactFaqs;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ContactAdminControlsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function settings(array $overrides = []): SiteSetting
    {
        return SiteSetting::factory()->create(array_merge([
            'company_name' => 'Acme Estates',
            'primary_phone' => '+8801700000000',
            'primary_email' => 'info@acme.test',
            'registered_address' => '12 Main Road, Dhaka',
        ], $overrides));
    }

    private function primaryOffice(array $overrides = []): Office
    {
        return Office::factory()->create(array_merge([
            'site_setting_id' => SiteSetting::query()->value('id'),
            'name' => 'Head Office',
            'type' => OfficeType::Registered->value,
            'address' => '12 Main Road, Dhaka',
            'business_hours' => 'Sun-Thu, 9:00-18:00',
            'is_primary' => true,
        ], $overrides));
    }

    public function test_defaults_render_with_the_live_phone_not_a_typed_one(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('How do I book a site visit?')
            ->assertSee('How do I find out the price of a home?')
            ->assertSee('I own land. How does a joint venture begin?')
            ->assertSee('I am an existing customer. Who do I contact about my home?')
            ->assertSee('+8801700000000')
            ->assertSee('info@acme.test')
            ->assertDontSee('{phone}')
            ->assertDontSee('{email}')
            ->assertDontSee('{hours}')
            ->assertDontSee('{office_address}');
    }

    public function test_missing_phone_falls_back_to_the_hotline_phrase(): void
    {
        $this->settings(['primary_phone' => null]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('How do I book a site visit?')
            ->assertSee('or call the sales hotline shown on this page')
            ->assertDontSee('{phone}');
    }

    public function test_hours_question_waits_for_verified_hours_then_shows_them_live(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('When is the head office open?');

        $this->primaryOffice();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('When is the head office open?')
            ->assertSee('The head office at 12 Main Road, Dhaka is open Sun-Thu, 9:00-18:00.');
    }

    public function test_existing_customer_question_waits_for_a_contact_channel(): void
    {
        $settings = $this->settings(['primary_phone' => null, 'primary_email' => null]);

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('I am an existing customer. Who do I contact about my home?');

        $settings->update(['primary_email' => 'care@acme.test']);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('I am an existing customer. Who do I contact about my home?')
            ->assertSee('Write to care@acme.test or call the sales hotline shown on this page');
    }

    public function test_stored_faqs_replace_the_defaults_and_tokens_still_resolve(): void
    {
        $this->settings(['contact_faqs' => [
            ['question' => 'Can I pay in instalments?', 'answer' => 'Yes — ask the sales team on {phone}.'],
        ]]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Can I pay in instalments?')
            ->assertSee('Yes — ask the sales team on +8801700000000.')
            ->assertDontSee('How do I book a site visit?')
            ->assertDontSee('{phone}');
    }

    public function test_empty_stored_faqs_fall_back_to_the_defaults(): void
    {
        $this->settings(['contact_faqs' => []]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('How do I book a site visit?')
            ->assertSee('How do I find out the price of a home?');
    }

    public function test_rich_text_answers_render_as_html_with_plain_text_schema(): void
    {
        $this->settings(['contact_faqs' => [
            ['question' => 'Can I pay in instalments?', 'answer' => '<p>Call us on <strong>{phone}</strong> any time.</p>'],
        ]]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('<strong>+8801700000000</strong>', false)
            ->assertSee('FAQPage')
            // The same answer reaches the FAQPage schema as plain text,
            // with the strong tag stripped — this exact run of text only
            // exists in the JSON-LD, not in the rendered HTML.
            ->assertSee('Call us on +8801700000000 any time.');
    }

    public function test_an_answer_with_an_unknown_token_never_reaches_the_page(): void
    {
        $this->settings(['contact_faqs' => [
            ['question' => 'Do you deliver by pigeon?', 'answer' => 'Call {pigeon} to arrange it.'],
            ['question' => 'Can I pay in instalments?', 'answer' => 'Yes — ask the sales team.'],
        ]]);

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('Do you deliver by pigeon?')
            ->assertDontSee('{pigeon}')
            ->assertSee('Can I pay in instalments?');
    }

    public function test_picked_hero_image_wins_over_the_mehnur_photo(): void
    {
        $picked = Media::factory()->public()->create(['title' => 'Picked contact hero']);
        $mehnur = Media::factory()->public()->create(['title' => 'About — Borak Mehnur']);

        $this->settings(['contact_hero_media_id' => $picked->getKey()]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('data-hero-photo', false)
            ->assertSee((string) $picked->uuid)
            ->assertDontSee((string) $mehnur->uuid);
    }

    public function test_hero_falls_back_to_the_mehnur_photo_when_nothing_is_picked(): void
    {
        $mehnur = Media::factory()->public()->create(['title' => 'About — Borak Mehnur']);

        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('data-hero-photo', false)
            ->assertSee((string) $mehnur->uuid);
    }

    public function test_private_picked_hero_falls_back_to_the_mehnur_photo(): void
    {
        $picked = Media::factory()->create(['title' => 'Picked contact hero']);
        $mehnur = Media::factory()->public()->create(['title' => 'About — Borak Mehnur']);

        $this->settings(['contact_hero_media_id' => $picked->getKey()]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('data-hero-photo', false)
            ->assertSee((string) $mehnur->uuid)
            ->assertDontSee((string) $picked->uuid);
    }

    public function test_hero_stays_navy_when_no_image_exists_at_all(): void
    {
        $this->settings();

        $this->get('/contact')
            ->assertOk()
            ->assertDontSee('data-hero-photo', false);
    }

    public function test_settings_form_prefills_the_five_standard_faqs(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $faqs = Livewire::test(ManageSettings::class)->get('data.contact_faqs');

        $this->assertCount(5, $faqs);

        $faqs = array_values($faqs);

        $this->assertSame(
            array_column(ContactFaqs::defaults(), 'question'),
            array_column($faqs, 'question'),
        );

        // RichEditor state is TipTap JSON in the form, so compare the
        // plain text each answer carries — which must be the standard
        // answer, tokens included.
        $this->assertSame(
            array_column(ContactFaqs::defaults(), 'answer'),
            array_map(fn (array $faq): string => $this->richTextToPlain($faq['answer'] ?? ''), $faqs),
        );
    }

    public function test_saving_the_prefilled_defaults_preserves_all_five(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = SiteSetting::query()->firstOrFail()->contact_faqs;

        $this->assertCount(5, $stored);
        $this->assertSame(
            array_column(ContactFaqs::defaults(), 'question'),
            array_column($stored, 'question'),
        );
        // The saved answers must be text (the RichEditor dehydrates to
        // HTML), never TipTap JSON or a cast "Array" string — and the
        // tokens must survive the round trip.
        $this->assertSame(
            array_column(ContactFaqs::defaults(), 'answer'),
            array_map(fn (array $faq): string => trim(strip_tags((string) $faq['answer'])), $stored),
        );
    }

    public function test_editing_one_faq_and_saving_keeps_the_other_four(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $edited = array_map(
            static fn (array $faq): array => ['question' => $faq['question'], 'answer' => $faq['answer']],
            ContactFaqs::defaults(),
        );
        $edited[0]['question'] = 'How do I arrange a site visit?';

        Livewire::test(ManageSettings::class)
            ->fillForm(['contact_faqs' => $edited])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = SiteSetting::query()->firstOrFail()->contact_faqs;

        $this->assertCount(5, $stored);
        $this->assertSame('How do I arrange a site visit?', $stored[0]['question']);
        $this->assertSame('How do I find out the price of a home?', $stored[1]['question']);
        $this->assertStringContainsString('{phone}', (string) $stored[0]['answer']);
    }

    /**
     * RichEditor form state is TipTap JSON; pull the plain text out of
     * it (a plain string passes through untouched).
     */
    private function richTextToPlain(mixed $value): string
    {
        if (is_string($value)) {
            return trim(strip_tags($value));
        }

        if (! is_array($value)) {
            return '';
        }

        $text = '';

        $walk = function (mixed $node) use (&$walk, &$text): void {
            if (! is_array($node)) {
                return;
            }

            if (isset($node['text']) && is_string($node['text'])) {
                $text .= $node['text'];
            }

            foreach ($node['content'] ?? [] as $child) {
                $walk($child);
            }
        };

        $walk($value);

        return $text;
    }
}
