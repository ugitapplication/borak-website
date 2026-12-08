<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Models\Committee;
use App\Models\Person;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Demo-match pass for the Leadership admin rebuild (PR #104 feedback):
 * the People edit/create pages must LOOK like the Pages editor — the
 * shared status-card styles, pill header and save actions, honest
 * publication helper text, a visible committee list on live records,
 * and a day-first appointed-on date. Behaviour is unchanged; these
 * tests pin the visual hooks in the rendered markup so a regression
 * back to stock Filament shows up here.
 */
class PersonDemoMatchTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_published_edit_page_renders_the_shared_status_card_styles(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // The shared styles partial renders its <style> block on the page.
        $this->assertStringContainsString('.borak-status-card > .fi-section', $html);
        $this->assertStringContainsString('.borak-status-dot', $html);
        // And the card itself carries the classes the styles target.
        $this->assertMatchesRegularExpression('/class="[^"]*borak-status-card[^"]*"/', $html);
        $this->assertStringContainsString('<span class="borak-status-dot"></span>', $html);
        $this->assertStringContainsString('Published — Live since', $html);
    }

    public function test_header_actions_and_save_are_pills(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // A real button carries the pill class — the stylesheet text
        // alone would also match, so require a <button> tag.
        $this->assertMatchesRegularExpression('/<button[^>]*borak-pill-btn/', $html);
        $this->assertStringContainsString('Save changes', $html);
        $this->assertStringContainsString('Unpublish', $html);
        $this->assertStringContainsString('History & review', $html);
    }

    public function test_published_helper_says_a_publish_button_will_appear_after_saving(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // A clean Published record has no Publish changes button yet —
        // the old text promised one "at the top".
        $this->assertStringContainsString('a Publish changes button will appear at the top once you have saved edits to publish', $html);
        $this->assertStringNotContainsString('from the Publish changes button at the top once saved', $html);
    }

    public function test_changed_helper_names_the_publish_changes_button_at_the_top(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create([
            'publication_status' => PublicationStatus::Changed,
            'published_at' => now()->subDay(),
        ]);

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // A Changed record already has pending edits, so the button is
        // already at the top — no "once saved".
        $this->assertStringContainsString('publish them from the Publish changes button at the top.', $html);
        $this->assertStringNotContainsString('once saved', $html);
    }

    public function test_draft_helper_names_the_publish_button_at_the_top(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Publish from the Publish button at the top', $html);
    }

    public function test_live_record_shows_its_committees_as_a_read_only_list(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();
        $committee = Committee::factory()->published()->create(['name' => 'Audit Committee']);
        $person->committees()->attach($committee->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Audit Committee', $html);
        $this->assertStringContainsString('Chairperson', $html);
        $this->assertStringContainsString(CommitteeResource::getUrl('edit', ['record' => $committee]), $html);
        $this->assertStringContainsString('read-only here for now', $html);
    }

    public function test_live_record_with_no_committees_says_so(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('This person is not on any committee.', $html);
    }

    public function test_draft_record_shows_no_read_only_committee_list(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // The repeater is editable on a draft, so there is no read-only
        // list and no "not on any committee" line.
        $this->assertStringNotContainsString('This person is not on any committee.', $html);
        $this->assertStringNotContainsString('read-only here for now', $html);
    }

    public function test_appointed_on_displays_day_first(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create(['appointed_on' => '2021-03-12']);

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        // The picker is non-native, so the day-first format below is
        // what the browser shows (a native date input would render in
        // the browser's own locale, mm/dd/yyyy). The formatted value
        // itself is set by the picker script at runtime, so the test
        // pins the format the component is configured with.
        $this->assertStringContainsString('displayFormat: \'DD\\/MM\\/YYYY\'', $html);
        $this->assertStringNotContainsString('displayFormat: \'MM/DD/YYYY\'', $html);
    }

    public function test_create_page_renders_shared_styles_and_a_pill_save(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        $html = html_entity_decode(Livewire::test(CreatePerson::class)->html(), ENT_QUOTES);

        $this->assertStringContainsString('.borak-status-card > .fi-section', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*borak-pill-btn/', $html);
        $this->assertStringContainsString('Save draft', $html);
    }

    private function editPersonHtml(Person $person, mixed $actor): string
    {
        $this->actingAs($actor);

        return Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])->html();
    }
}
