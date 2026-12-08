<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Support\Roles;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 5b: field renames (audit §4.6), the Google preview + live
 * counter, the mobile sticky-bar overflow menu, and the avatar CSP fix.
 * Labels and helper text only — no behaviour change except the web
 * address lock (edit sits behind "Change address") and the
 * composition mode being asked once at creation.
 */
class Phase5bFieldRenamesTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function page(): Page
    {
        return Page::factory()->create(['template' => 'default']);
    }

    private function decodedHtml(mixed $test): string
    {
        return html_entity_decode($test->html(), ENT_QUOTES);
    }

    public function test_create_form_asks_what_kind_of_page_once_with_plain_options(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $test = Livewire::test(CreatePage::class);

        $field = $test->instance()->getSchemaComponent('form.content_type');

        $this->assertInstanceOf(Select::class, $field);
        $this->assertSame('What kind of page is this?', $field->getLabel());
        $this->assertSame([
            Page::CONTENT_TYPE_HTML => 'A simple text page',
            Page::CONTENT_TYPE_BLOCKS => 'A designed page with sections',
        ], $field->getOptions());

        $html = $this->decodedHtml($test);

        $this->assertStringContainsString('What kind of page is this?', $html);
        $this->assertStringNotContainsString('Composition mode', $html);
        $this->assertStringNotContainsString('Rich text', $html);
        $this->assertStringNotContainsString('Page Builder', $html);
    }

    public function test_edit_form_shows_page_kind_as_a_tag_not_a_dropdown(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $test = Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()]);

        $field = $test->instance()->getSchemaComponent('form.edit.content_type');

        $this->assertInstanceOf(Hidden::class, $field);

        $tag = $test->instance()->getSchemaComponent('form.edit.content_type_tag');

        $this->assertInstanceOf(Placeholder::class, $tag);
        $this->assertSame('Page kind', $tag->getLabel());

        $html = $this->decodedHtml($test);

        $this->assertStringContainsString('A simple text page', $html);
        $this->assertStringNotContainsString('Composition mode', $html);
        $this->assertStringNotContainsString('What kind of page is this?', $html);
    }

    public function test_web_address_is_locked_on_edit_until_change_address_is_pressed(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $page = $this->page();

        $test = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

        $field = $test->instance()->getSchemaComponent('form.edit.slug');

        $this->assertSame('Web address', $field->getLabel());
        $this->assertTrue($field->isDisabled());

        $html = $this->decodedHtml($test);

        $this->assertStringContainsString('Change address', $html);
        $this->assertStringContainsString('press Change address to edit it.', $html);
        $this->assertStringNotContainsString('No redirect is created automatically', $html);

        $test->set('data.slug_unlocked', true);

        $this->assertFalse($test->instance()->getSchemaComponent('form.edit.slug')->isDisabled());

        $unlockedHtml = $this->decodedHtml($test);

        $this->assertStringContainsString('Changing this breaks the current link', $unlockedHtml);
        $this->assertStringContainsString('No redirect is created automatically', $unlockedHtml);
    }

    public function test_renamed_labels_and_search_and_sharing_section(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $test = Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()]);

        $labels = [
            'form.edit.excerpt' => 'Short summary',
            'form.edit.template' => 'Page layout',
            'form.edit.requires_review' => 'Needs a reviewer’s OK before it can go live',
            'form.edit.meta_title' => 'Search title',
            'form.edit.meta_description' => 'Search description',
            'form.edit.canonical_url' => 'Preferred web address (usually leave blank)',
        ];

        foreach ($labels as $path => $label) {
            $this->assertSame($label, $test->instance()->getSchemaComponent($path)->getLabel(), $path);
        }

        $html = $this->decodedHtml($test);

        $this->assertStringContainsString('Search & sharing', $html);
        $this->assertStringContainsString('Used in page listings. Keep it to one or two sentences.', $html);
        $this->assertStringNotContainsString('Requires review', $html);
        $this->assertStringNotContainsString('Canonical URL', $html);
    }

    public function test_search_description_counter_and_google_preview_update_live(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $page = $this->page();

        $test = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->set('data.title', 'About Borak')
            ->set('data.meta_title', 'About Borak — Real Estate')
            ->set('data.excerpt', 'A short summary of the company.')
            ->set('data.meta_description', 'A short description');

        $html = $this->decodedHtml($test);

        // The live 0/160 counter sits under the search description field.
        $this->assertStringContainsString('(19/160 characters)', $html);
        // The Google preview shows the search title, address and text.
        $this->assertStringContainsString('About Borak — Real Estate', $html);
        $this->assertStringContainsString('A short description', $html);
        $this->assertStringContainsString('/'.$page->slug, $html);

        // Empty search description falls back to the short summary.
        $fallback = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->set('data.title', 'About Borak')
            ->set('data.excerpt', 'A short summary of the company.')
            ->set('data.meta_description', '');

        $fallbackHtml = $this->decodedHtml($fallback);

        $this->assertStringContainsString('(0/160 characters)', $fallbackHtml);
        $this->assertStringContainsString('A short summary of the company.', $fallbackHtml);
    }

    public function test_sticky_bar_has_an_overflow_menu_on_edit_and_create(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $editHtml = $this->decodedHtml(Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()]));

        $this->assertStringContainsString('More actions', $editHtml);
        $this->assertStringContainsString('max-sm:hidden', $editHtml);
        $this->assertStringContainsString('sm:hidden', $editHtml);

        $createHtml = $this->decodedHtml(Livewire::test(CreatePage::class));

        $this->assertStringContainsString('More actions', $createHtml);
        $this->assertStringContainsString('max-sm:hidden', $createHtml);
        $this->assertStringContainsString('sm:hidden', $createHtml);
    }

    public function test_saving_with_an_unlocked_web_address_persists_the_new_address(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $page = $this->page();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->set('data.slug_unlocked', true)
            ->fillForm([
                'title' => 'Renamed page',
                'slug' => 'renamed-page',
                'content' => '<p>Body</p>',
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('renamed-page', $page->refresh()->slug);
    }
}
