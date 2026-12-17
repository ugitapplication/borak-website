<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\EditCommittee;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Models\Redirect;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PersonFormPhase3Test extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_committees_save_from_the_person_create_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $audit = Committee::factory()->create(['name' => 'Audit Committee']);
        $risk = Committee::factory()->create(['name' => 'Investment & Risk Committee']);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Committee Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'committees' => [
                    ['committee_id' => $audit->getKey(), 'role' => 'Chairperson', 'display_order' => 0],
                    ['committee_id' => $risk->getKey(), 'role' => 'Member', 'display_order' => 5],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Committee Person')->sole();

        $this->assertSame(2, $person->committees()->count());
        $this->assertSame('Chairperson', $person->committees()->where('committees.id', $audit->getKey())->firstOrFail()->pivot->role);
        $this->assertSame(0, (int) $person->committees()->where('committees.id', $audit->getKey())->firstOrFail()->pivot->display_order);
        $this->assertSame('Member', $person->committees()->where('committees.id', $risk->getKey())->firstOrFail()->pivot->role);
        $this->assertSame(5, (int) $person->committees()->where('committees.id', $risk->getKey())->firstOrFail()->pivot->display_order);
    }

    public function test_committees_can_be_replaced_from_the_person_edit_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $audit = Committee::factory()->create(['name' => 'Audit Committee']);
        $risk = Committee::factory()->create(['name' => 'Investment & Risk Committee']);
        $person = Person::factory()->draft()->board()->create(['name' => 'Replace Committees Person']);
        $person->committees()->attach($audit->getKey(), ['role' => 'Member', 'display_order' => 0]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm([
                'committees' => [
                    ['committee_id' => $risk->getKey(), 'role' => 'Chairperson', 'display_order' => 0],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame(1, $person->committees()->count());
        $this->assertSame($risk->getKey(), $person->committees()->firstOrFail()->getKey());
        $this->assertSame('Chairperson', $person->committees()->firstOrFail()->pivot->role);
    }

    public function test_teams_repeater_typed_order_persists(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $executive = LeadershipGroup::where('slug', 'executive')->firstOrFail();
        $person = Person::factory()->draft()->create(['name' => 'Reorder Person']);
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

        $this->actingAs($manager);

        // The rows are submitted in a different sequence than their
        // typed numbers — executive first with 1, board second with 0.
        // The saved pivot order must follow the typed numbers, not the
        // row sequence.
        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm([
                'memberships' => [
                    ['leadership_group_id' => $executive->getKey(), 'designation' => 'Member', 'display_order' => 1, 'is_primary' => false],
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => 'Managing Director', 'display_order' => 0, 'is_primary' => true],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame(1, (int) $person->groups()->where('leadership_groups.id', $executive->getKey())->firstOrFail()->pivot->display_order);
        $this->assertSame(0, (int) $person->groups()->where('leadership_groups.id', LeadershipGroup::board()->getKey())->firstOrFail()->pivot->display_order);
        $this->assertSame('board', $person->primaryGroup()->slug);
    }

    public function test_committee_members_repeater_reorder_persists_pivot_order(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $first = Person::factory()->published()->board()->create(['name' => 'First Member']);
        $second = Person::factory()->published()->board()->create(['name' => 'Second Member']);
        $committee = Committee::factory()->create();
        $committee->members()->attach($first->getKey(), ['role' => 'Member', 'display_order' => 0]);
        $committee->members()->attach($second->getKey(), ['role' => 'Member', 'display_order' => 1]);

        $this->actingAs($manager);

        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->fillForm([
                'members' => [
                    ['person_id' => $second->getKey(), 'role' => 'Member', 'display_order' => 1],
                    ['person_id' => $first->getKey(), 'role' => 'Member', 'display_order' => 0],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $committee->refresh();

        $this->assertSame(0, (int) $committee->members()->where('people.id', $second->getKey())->firstOrFail()->pivot->display_order);
        $this->assertSame(1, (int) $committee->members()->where('people.id', $first->getKey())->firstOrFail()->pivot->display_order);
    }

    public function test_message_pdf_can_be_uploaded_from_the_person_create_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Upload Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'message_document_upload' => UploadedFile::fake()->createWithContent(
                    'message.pdf',
                    "%PDF-1.4\n%fake-body\n%%EOF",
                ),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Upload Person')->sole();

        $this->assertNotNull($person->message_document_media_id);

        $media = $person->messageDocument;

        $this->assertSame('document', $media->category);
        $this->assertSame('application/pdf', $media->mime_type);
        $this->assertSame('public', $media->visibility);
    }

    public function test_changing_a_published_persons_slug_creates_a_redirect(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->board()->create([
            'name' => 'Original Name',
            'slug' => 'original-slug',
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm(['slug' => 'renamed-slug'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('renamed-slug', $person->fresh()->slug);

        $redirect = Redirect::query()->where('source_path', '/company/leadership/original-slug')->sole();

        $this->assertSame('/company/leadership/renamed-slug', $redirect->target_url);
        $this->assertSame(301, $redirect->status_code->value);
        $this->assertTrue($redirect->is_active);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('A redirect from /company/leadership/original-slug to this address was saved.');
    }

    public function test_changing_a_draft_persons_slug_creates_no_redirect(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->board()->create([
            'name' => 'Draft Name',
            'slug' => 'draft-slug',
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm(['slug' => 'draft-renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('draft-renamed', $person->fresh()->slug);
        $this->assertSame(0, Redirect::query()->count());
    }

    public function test_slug_change_updates_an_existing_redirect_for_the_old_address(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->board()->create([
            'name' => 'Original Name',
            'slug' => 'original-slug',
        ]);
        Redirect::query()->create([
            'source_path' => '/company/leadership/original-slug',
            'target_url' => '/company/leadership/elsewhere',
            'status_code' => 301,
            'is_active' => true,
            'created_by' => $manager->getKey(),
            'updated_by' => $manager->getKey(),
        ]);
        Redirect::query()->create([
            'source_path' => '/company/leadership/older-slug',
            'target_url' => '/company/leadership/original-slug',
            'status_code' => 301,
            'is_active' => true,
            'created_by' => $manager->getKey(),
            'updated_by' => $manager->getKey(),
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm(['slug' => 'renamed-slug'])
            ->call('save')
            ->assertHasNoFormErrors();

        // One row per source: the old rule is updated, not duplicated,
        // and the older rule is flattened onto the new address.
        $this->assertSame(1, Redirect::query()->where('source_path', '/company/leadership/original-slug')->count());
        $this->assertSame(
            '/company/leadership/renamed-slug',
            Redirect::query()->where('source_path', '/company/leadership/original-slug')->sole()->target_url,
        );
        $this->assertSame(
            '/company/leadership/renamed-slug',
            Redirect::query()->where('source_path', '/company/leadership/older-slug')->sole()->target_url,
        );
    }

    public function test_slug_collision_with_a_deleted_record_points_to_the_trash(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $deleted = Person::factory()->draft()->board()->create([
            'name' => 'Deleted Person',
            'slug' => 'deleted-person',
        ]);
        $deleted->delete();

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Deleted Person',
                'slug' => 'deleted-person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug'])
            ->assertSee('A deleted leadership record already uses this address.');

        $this->assertSame(0, Person::query()->where('name', 'Deleted Person')->count());
        $this->assertSame(1, Person::onlyTrashed()->where('slug', 'deleted-person')->count());
    }

    public function test_slug_generated_from_the_name_of_a_deleted_record_is_also_blocked(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $deleted = Person::factory()->draft()->board()->create([
            'name' => 'Deleted Person',
            'slug' => 'deleted-person',
        ]);
        $deleted->delete();

        $this->actingAs($manager);

        // The slug field is left blank here, so the address is generated
        // from the name — the backstop in normalisation must catch the
        // trashed collision instead of hitting the database unique index.
        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Deleted Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertSame(0, Person::query()->where('name', 'Deleted Person')->count());
    }

    public function test_requires_review_toggle_is_visible_to_an_editor_holding_submit_review(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        Livewire::test(CreatePerson::class)
            ->assertFormFieldVisible('requires_review')
            ->assertSee('Requires review');
    }

    public function test_order_fields_are_labelled_by_scope(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->assertSee('Order in this team')
            ->assertSee('Order across all teams (tiebreak)');
    }

    public function test_publication_helper_does_not_promise_a_publish_button_on_create(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->board()->create(['name' => 'Live Person']);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->assertSee('After saving, publish the record from its Edit page')
            ->assertDontSee('Publish button at the top');

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('pending changes');
    }

    public function test_saving_a_live_record_leaves_its_committees_untouched(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $audit = Committee::factory()->create(['name' => 'Audit Committee']);
        $person = Person::factory()->published()->board()->create(['name' => 'Live Committees Person']);
        $person->committees()->attach($audit->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm(['name' => 'Live Committees Person Updated'])
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame(PublicationStatus::Changed, $person->publication_status);
        $this->assertSame(1, $person->committees()->count());
        $this->assertSame('Chairperson', $person->committees()->firstOrFail()->pivot->role);
    }
}
