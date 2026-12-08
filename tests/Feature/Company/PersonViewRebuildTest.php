<?php

namespace Tests\Feature\Company;

use App\Filament\Resources\People\Pages\ViewPerson;
use App\Filament\Resources\People\PersonResource;
use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Support\Media\MediaUrlResolver;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PersonViewRebuildTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_bio_and_message_render_as_formatted_html_with_the_portrait_first(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        $person = Person::factory()->draft()->create([
            'bio' => '<p>A <strong>formatted</strong> biography.</p>',
            'message' => '<p>A <em>formatted</em> message.</p>',
            'photo_media_id' => $image->getKey(),
        ]);

        $this->actingAs($manager);

        $html = Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertSeeHtml('<strong>formatted</strong>')
            ->assertSeeHtml('<em>formatted</em>')
            ->assertDontSeeHtml('&lt;strong&gt;formatted&lt;/strong&gt;')
            ->assertDontSeeHtml('&lt;em&gt;formatted&lt;/em&gt;')
            ->html();

        $thumbUrl = app(MediaUrlResolver::class)->absoluteUrl($image, 'thumb');

        $this->assertStringContainsString($thumbUrl, $html);
        $this->assertLessThan(
            strpos($html, '<strong>formatted</strong>'),
            strpos($html, $thumbUrl),
            'The portrait must render before the biography on the View page.',
        );
        $this->assertLessThan(
            strpos($html, '<em>formatted</em>'),
            strpos($html, $thumbUrl),
            'The portrait must render before the message on the View page.',
        );
    }

    public function test_an_empty_biography_shows_a_muted_note_instead_of_empty_markup(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        // Salina Ali's stored biography is an empty RichEditor paragraph.
        $person = Person::factory()->draft()->create(['bio' => '<p></p>', 'message' => '']);

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('No biography yet')
            ->assertSee('No message yet')
            ->assertDontSeeHtml('&lt;p&gt;&lt;/p&gt;');
    }

    public function test_view_page_has_edit_preview_history_and_duplicate_actions(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->create();

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertActionVisible('edit')
            ->assertActionVisible('preview')
            ->assertActionVisible('history')
            ->assertActionVisible('duplicate');
    }

    public function test_duplicate_creates_a_draft_copy_with_a_new_slug_and_the_same_memberships(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $executive = LeadershipGroup::where('slug', 'executive')->firstOrFail();
        $committee = Committee::factory()->create();
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        $person = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'slug' => 'ayesha-rahman',
            'photo_media_id' => $image->getKey(),
        ]);
        $person->groups()->attach(LeadershipGroup::board()->getKey(), [
            'designation' => 'Managing Director',
            'display_order' => 0,
            'is_primary' => true,
        ]);
        $person->groups()->attach($executive->getKey(), [
            'designation' => 'Member',
            'display_order' => 1,
            'is_primary' => false,
        ]);
        $person->committees()->attach($committee->getKey(), [
            'role' => 'Member',
            'display_order' => 0,
            'started_on' => '2022-01-15',
            'ended_on' => null,
        ]);

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->callAction('duplicate')
            ->assertHasNoActionErrors();

        $copy = Person::query()->where('slug', 'ayesha-rahman-copy')->sole();

        $this->assertSame('Ayesha Rahman (Copy)', $copy->name);
        $this->assertSame('Director', $copy->position_title);
        $this->assertTrue($copy->isDraft());
        $this->assertNull($copy->published_at);
        $this->assertNull($copy->approved_by);
        $this->assertSame($image->getKey(), $copy->photo_media_id);
        $this->assertSame($manager->getKey(), $copy->created_by);
        $this->assertSame(2, $copy->groups()->count());
        $this->assertSame('board', $copy->primaryGroup()->slug);
        $this->assertSame('Managing Director', $copy->designationForGroup(LeadershipGroup::board()));
        $this->assertSame('Member', $copy->designationForGroup($executive));
        $this->assertSame(1, $copy->committees()->count());
        $this->assertSame('Member', $copy->committees()->firstOrFail()->pivot->role);
        $this->assertSame('2022-01-15', (string) $copy->committees()->firstOrFail()->pivot->started_on);
        $this->assertSame(0, $copy->revisions()->count());
        $this->assertSame(0, $copy->publicationEvents()->count());

        // The original is untouched.
        $person->refresh();

        $this->assertSame('Ayesha Rahman', $person->name);
        $this->assertSame('ayesha-rahman', $person->slug);
        $this->assertTrue($person->isPublished());
    }

    public function test_duplicate_lands_on_the_copy_edit_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->create(['slug' => 'ayesha-rahman']);

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->callAction('duplicate')
            ->assertHasNoActionErrors()
            ->assertRedirect(PersonResource::getUrl('edit', [
                'record' => Person::query()->where('slug', 'ayesha-rahman-copy')->sole(),
            ]));
    }
}
