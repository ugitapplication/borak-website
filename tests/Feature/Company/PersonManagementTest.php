<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\People\Pages\ViewPerson;
use App\Models\ContentRevision;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\Person;
use App\Support\Media\MediaUrlResolver;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PersonManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_content_manager_can_create_a_draft_leadership_record_with_a_revision(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Ayesha Rahman',
                'position_title' => 'Chairman',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'bio' => 'A verified professional biography.',
                'display_order' => 3,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Ayesha Rahman')->sole();

        $this->assertSame(1, $person->groups()->count());
        $this->assertSame(LeadershipGroup::board()->getKey(), $person->primaryGroup()->getKey());
        $this->assertSame('Chairman', $person->position_title);
        $this->assertSame(3, $person->display_order);
        $this->assertSame(PublicationStatus::Draft, $person->publication_status);
        $this->assertNull($person->published_at);
        $this->assertSame($manager->getKey(), $person->created_by);
        $this->assertSame($manager->getKey(), $person->updated_by);
        $this->assertSame(0, $person->publicationEvents()->count());

        $revision = $person->revisions()->sole();

        $this->assertSame(ContentRevision::ORIGIN_CREATE, $revision->origin);
        $this->assertSame('person', $revision->snapshot['kind']);
        $this->assertSame('Ayesha Rahman', $revision->snapshot['fields']['name']);
    }

    public function test_editor_cannot_publish_a_leadership_record(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $person = Person::factory()->draft()->create();

        $this->assertFalse(Gate::forUser($editor)->allows('publish', $person));
        $this->assertTrue(Gate::forUser($editor)->allows('update', $person));

        $this->actingAs($editor);

        Livewire::test(ListPeople::class)
            ->assertTableActionHidden('publish', $person);
    }

    public function test_content_manager_can_publish_and_unpublish_from_the_leadership_table(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create();

        $this->actingAs($manager);

        Livewire::test(ListPeople::class)
            ->assertTableActionVisible('publish', $person)
            ->callTableAction('publish', $person)
            ->assertHasNoTableActionErrors();

        $person->refresh();

        $this->assertSame(PublicationStatus::Published, $person->publication_status);
        $this->assertNotNull($person->published_at);
        $this->assertSame(
            PublicationEventType::Published,
            $person->publicationEvents()->firstOrFail()->event,
        );

        Livewire::test(ListPeople::class)
            ->callTableAction('unpublish', $person)
            ->assertHasNoTableActionErrors();

        $person->refresh();

        $this->assertSame(PublicationStatus::Draft, $person->publication_status);
        $this->assertNull($person->published_at);
        $this->assertSame(
            PublicationEventType::Unpublished,
            $person->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_editing_a_leadership_record_records_a_new_revision(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create([
            'name' => 'Original Name',
            'publication_status' => PublicationStatus::Draft,
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm([
                'name' => 'Updated Name',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::where('slug', 'executive')->firstOrFail()->getKey(), 'designation' => 'General Manager', 'display_order' => 0, 'is_primary' => true],
                ],
                'display_order' => 7,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame('Updated Name', $person->name);
        $this->assertSame('executive', $person->primaryGroup()->slug);
        $this->assertSame('General Manager', $person->designationForGroup($person->primaryGroup()));
        $this->assertSame(7, $person->display_order);
        $this->assertSame($manager->getKey(), $person->updated_by);

        $revision = $person->revisions()->latest('revision_number')->firstOrFail();

        $this->assertSame(ContentRevision::ORIGIN_SAVE, $revision->origin);
        $this->assertSame('Updated Name', $revision->snapshot['fields']['name']);
        $this->assertSame('executive', $revision->snapshot['fields']['leadership_type']);
    }

    public function test_review_approval_is_required_before_a_leadership_record_can_publish(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create([
            'name' => 'Review Person',
            'publication_status' => PublicationStatus::Draft,
        ]);

        app(ContentRevisionRecorder::class)->record($person, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($person, $author, 'Please review the verified biography.');

        $this->actingAs($reviewer);

        Livewire::test(ListPeople::class)
            ->callTableAction('publish', $person)
            ->assertHasNoTableActionErrors();

        $this->assertSame(PublicationStatus::Draft, $person->fresh()->publication_status);
        $this->assertSame(0, $person->publicationEvents()->count());

        app(ReviewService::class)->approve($person, $reviewer, 'Verified.');

        Livewire::test(ListPeople::class)
            ->callTableAction('publish', $person)
            ->assertHasNoTableActionErrors();

        $this->assertSame(PublicationStatus::Published, $person->fresh()->publication_status);
        $this->assertSame(
            PublicationEventType::Published,
            $person->publicationEvents()->firstOrFail()->event,
        );
    }

    public function test_due_scheduled_leadership_record_is_published_by_the_scheduler(): void
    {
        Carbon::setTestNow('2026-11-20 12:00:00');

        $person = Person::factory()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => Carbon::parse('2026-11-20 10:00:00'),
        ]);

        $result = app(ScheduledPublisher::class)->run();

        $this->assertSame(1, $result['people']['published']);
        $this->assertSame(0, $result['people']['failed']);
        $this->assertSame(0, $result['people']['blocked']);

        $person->refresh();

        $this->assertSame(PublicationStatus::Published, $person->publication_status);
        $this->assertSame(
            PublicationEventType::AutoPublished,
            $person->publicationEvents()->firstOrFail()->event,
        );
        $this->assertNull($person->publicationEvents()->firstOrFail()->changed_by);
    }

    public function test_content_manager_can_pick_a_public_portrait_from_the_create_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->assertFormFieldExists('photo_media_id')
            ->fillForm([
                'name' => 'Portrait Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'photo_media_id' => $image->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            $image->getKey(),
            Person::query()->where('name', 'Portrait Person')->sole()->photo_media_id,
        );
    }

    public function test_content_manager_can_save_a_formatted_biography_and_message(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Formatted Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'bio' => '<p>A <strong>formatted</strong> biography.</p>',
                'message' => '<p>A <em>formatted</em> message.</p>',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Formatted Person')->sole();

        $this->assertSame('<p>A <strong>formatted</strong> biography.</p>', $person->bio);
        $this->assertSame('<p>A <em>formatted</em> message.</p>', $person->message);
        $this->assertStringContainsString('<strong>formatted</strong>', $person->bioHtml());
        $this->assertStringContainsString('<em>formatted</em>', $person->messageHtml());
    }

    public function test_an_over_long_biography_is_rejected_without_cutting_the_html(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Long Bio Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'bio' => '<p>'.str_repeat('x', 5001).'</p>',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['bio']);

        $this->assertSame(0, Person::query()->where('name', 'Long Bio Person')->count());
    }

    public function test_edit_form_shows_the_current_portrait_thumbnail(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        $person = Person::factory()->draft()->create(['photo_media_id' => $image->getKey()]);

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee(app(MediaUrlResolver::class)->absoluteUrl($image, 'thumb'));
    }

    public function test_view_page_shows_the_portrait_thumbnail(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $image = Media::factory()->create([
            'category' => Media::CATEGORY_IMAGE,
            'visibility' => Media::VISIBILITY_PUBLIC,
        ]);
        $person = Person::factory()->draft()->create(['photo_media_id' => $image->getKey()]);

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee(app(MediaUrlResolver::class)->absoluteUrl($image, 'thumb'));
    }

    public function test_content_manager_can_set_the_detail_fields_from_the_create_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Ayesha Rahman',
                'slug' => 'ayesha-rahman',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'appointed_on' => '2021-03-12',
                'other_appointments' => "Director, Unique Group\nDirector, Borak Real Estate Ltd.",
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Ayesha Rahman')->sole();

        $this->assertSame('ayesha-rahman', $person->slug);
        $this->assertSame('2021-03-12', $person->appointed_on->format('Y-m-d'));
        $this->assertSame(
            "Director, Unique Group\nDirector, Borak Real Estate Ltd.",
            $person->other_appointments,
        );
    }

    public function test_slug_is_generated_from_the_name_when_left_blank(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Ayesha Rahman',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'ayesha-rahman',
            Person::query()->where('name', 'Ayesha Rahman')->sole()->slug,
        );
    }

    public function test_view_page_shows_the_new_detail_fields(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->draft()->create([
            'slug' => 'ayesha-rahman',
            'appointed_on' => '2021-03-12',
            'other_appointments' => 'Director, Unique Group',
        ]);

        $this->actingAs($manager);

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('ayesha-rahman')
            ->assertSee('Mar 12, 2021')
            ->assertSee('Director, Unique Group');
    }

    public function test_private_media_cannot_be_selected_as_a_public_portrait(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $private = Media::factory()->create([
            'visibility' => Media::VISIBILITY_PRIVATE,
        ]);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Portrait Person',
                'position_title' => 'Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'photo_media_id' => $private->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['photo_media_id']);

        $this->assertDatabaseMissing('people', ['name' => 'Portrait Person']);
    }

    public function test_content_manager_can_attach_a_public_message_pdf_from_the_create_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $document = Media::factory()->document()->public()->create(['title' => 'Test Message PDF']);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->assertFormFieldExists('message_document_media_id')
            ->fillForm([
                'name' => 'Document Person',
                'position_title' => 'Chairperson',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'message' => '<p>A personal message.</p>',
                'message_document_media_id' => $document->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            $document->getKey(),
            Person::query()->where('name', 'Document Person')->sole()->message_document_media_id,
        );
    }

    public function test_private_media_cannot_be_selected_as_a_message_pdf(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $private = Media::factory()->document()->create([
            'visibility' => Media::VISIBILITY_PRIVATE,
        ]);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Document Person',
                'position_title' => 'Chairperson',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'message_document_media_id' => $private->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['message_document_media_id']);

        $this->assertDatabaseMissing('people', ['name' => 'Document Person']);
    }

    public function test_content_manager_can_create_a_person_in_two_teams_with_different_designations(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $executive = LeadershipGroup::where('slug', 'executive')->firstOrFail();

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Two Team Person',
                'position_title' => 'Managing Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => 'Managing Director', 'display_order' => 0, 'is_primary' => true],
                    ['leadership_group_id' => $executive->getKey(), 'designation' => 'Member', 'display_order' => 1, 'is_primary' => false],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Two Team Person')->sole();

        $this->assertSame(2, $person->groups()->count());
        $this->assertSame('board', $person->primaryGroup()->slug);
        $this->assertSame('Managing Director', $person->designationForGroup(LeadershipGroup::board()));
        $this->assertSame('Member', $person->designationForGroup($executive));
    }

    public function test_a_person_without_any_team_is_rejected(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'No Team Person',
                'position_title' => 'Director',
                'memberships' => [],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['memberships']);

        $this->assertDatabaseMissing('people', ['name' => 'No Team Person']);
    }

    public function test_representing_and_credentials_persist_and_show_on_the_view_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Nominated Person',
                'position_title' => 'Director',
                'credentials' => 'FCA, FCS',
                'representing' => 'Unique Group',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Nominated Person')->sole();

        $this->assertSame('FCA, FCS', $person->credentials);
        $this->assertSame('Unique Group', $person->representing);
        $this->assertSame('Nominated Person FCA, FCS', $person->displayName());

        Livewire::test(ViewPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('FCA, FCS')
            ->assertSee('Unique Group');
    }

    public function test_edit_form_shows_existing_memberships(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $executive = LeadershipGroup::where('slug', 'executive')->firstOrFail();
        $person = Person::factory()->draft()->create(['name' => 'Edit Memberships Person']);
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

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->assertSee('Board of Directors')
            ->assertSee('Executive Management')
            ->assertSee('Managing Director')
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame(2, $person->groups()->count());
        $this->assertSame('Managing Director', $person->designationForGroup(LeadershipGroup::board()));
        $this->assertSame('Member', $person->designationForGroup($executive));
    }
}
