<?php

namespace Tests\Feature\Governance;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\Committees\Pages\EditCommittee;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Person;
use App\Models\Project;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CommitteeTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_governance_hub_hides_all_groups_and_shows_one_empty_state_when_nothing_is_published(): void
    {
        $response = $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Corporate Governance')
            ->assertSee('Governance content is not published yet')
            ->assertDontSee('Committees are not published yet')
            ->assertDontSee('Code of Conduct documents are not published yet')
            ->assertDontSee('Governance documents are not published yet')
            ->assertDontSee('Board Committees')
            ->assertDontSee('Code of Conduct')
            ->assertDontSee('id="board-committees"', false)
            ->assertDontSee('id="code-of-conduct"', false)
            ->assertDontSee('id="corporate-governance"', false)
            ->assertDontSee('href="#board-committees"', false)
            ->assertDontSee('href="#code-of-conduct"', false)
            ->assertDontSee('href="#corporate-governance"', false);

        $this->assertSame(1, substr_count((string) $response->getContent(), 'empty-state__title'));
    }

    public function test_governance_hub_committee_card_shows_the_chair_and_published_members_only(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $unpublishedMember = Person::factory()->draft()->create([
            'name' => 'Unpublished Person',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Chairperson', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
            $unpublishedMember->getKey() => ['role' => 'member', 'display_order' => 2],
        ]);

        $response = $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee($chair->name)
            ->assertSee('Chairperson')
            // Members render as avatars only — the member's initials in
            // the avatar stack, not their name.
            ->assertSee('>TH<', false)
            ->assertSee('2 members')
            ->assertDontSee('Unpublished Person');

        // The type is "Audit Committee" and so is the name — the type
        // label must not print a second time on the card.
        $this->assertSame(1, substr_count((string) $response->getContent(), 'Audit Committee'));
    }

    public function test_governance_hub_shows_the_type_label_when_it_differs_from_the_committee_name(): void
    {
        Committee::factory()->published()->create([
            'name' => 'Audit & Risk Committee',
            'slug' => 'audit-risk-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Audit & Risk Committee')
            ->assertSee('Audit Committee');
    }

    public function test_governance_hub_and_listing_render_nothing_for_an_empty_charter(): void
    {
        Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'charter' => '<p></p>',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertDontSee('<p></p>', false)
            ->assertDontSee('&lt;p&gt;&lt;/p&gt;', false);

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertDontSee('<p></p>', false)
            ->assertDontSee('&lt;p&gt;&lt;/p&gt;', false);
    }

    public function test_governance_hub_shows_only_the_committees_group_when_only_committees_are_published(): void
    {
        Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Audit Committee')
            ->assertSee('id="board-committees"', false)
            ->assertSee('href="#board-committees"', false)
            ->assertDontSee('id="code-of-conduct"', false)
            ->assertDontSee('id="corporate-governance"', false)
            ->assertDontSee('href="#code-of-conduct"', false)
            ->assertDontSee('href="#corporate-governance"', false)
            ->assertDontSee('Governance content is not published yet');
    }

    public function test_committees_list_returns_200_and_lists_published_committees_only(): void
    {
        $published = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        Committee::factory()->create([
            'name' => 'Draft Committee Nobody Sees',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee('Draft Committee Nobody Sees');
    }

    public function test_committees_listing_uses_the_photographic_hero_and_redesigned_cards(): void
    {
        $project = Project::factory()->published()->create(['is_featured' => true]);
        $media = Media::factory()->public()->create(['path' => 'media/originals/hero-cover.jpg']);

        MediaReference::query()->create([
            'media_id' => $media->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $unpublishedMember = Person::factory()->draft()->create([
            'name' => 'Unpublished Person',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Chairperson', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
            $unpublishedMember->getKey() => ['role' => 'member', 'display_order' => 2],
        ]);

        // A second committee so the stagger delay appears on the grid.
        Committee::factory()->published()->create([
            'name' => 'Nomination & Remuneration Committee',
            'slug' => 'nomination-remuneration-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertSee('/storage/media/variants/medium/'.$media->uuid.'.jpg', false)
            ->assertSee('data-reveal', false)
            ->assertSee('--reveal-delay: 60ms', false)
            ->assertSee($chair->name)
            ->assertSee('Chairperson')
            // The chair renders as a monogram (no photo attached) and the
            // member as an avatar initial — not as plain names.
            ->assertSee('>AR<', false)
            ->assertSee('>TH<', false)
            ->assertSee('2 members')
            ->assertDontSee('Unpublished Person')
            // The old plain card printed "Role: Name · N members" on one
            // line; the redesigned card keeps role and name separate.
            ->assertDontSee('Chairperson:');
    }

    public function test_committee_detail_uses_the_photographic_hero(): void
    {
        $project = Project::factory()->published()->create(['is_featured' => true]);
        $media = Media::factory()->public()->create(['path' => 'media/originals/hero-cover.jpg']);

        MediaReference::query()->create([
            'media_id' => $media->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => Project::MEDIA_FIELD_COVER,
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'charter' => 'The audit committee oversees financial reporting.',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertOk()
            ->assertSee('/storage/media/variants/medium/'.$media->uuid.'.jpg', false)
            ->assertSee('data-reveal', false)
            ->assertSee('>Audit Committee</h1>', false)
            ->assertSee('The audit committee oversees financial reporting.');
    }

    public function test_committee_detail_hero_falls_back_to_the_gradient_when_no_cover_exists(): void
    {
        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertOk()
            ->assertSee('>Audit Committee</h1>', false)
            ->assertSee('data-reveal', false)
            ->assertDontSee('/storage/media/variants/medium/', false);
    }

    public function test_committee_detail_hides_the_type_label_when_it_matches_the_committee_name(): void
    {
        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertOk()
            ->assertDontSee('<p class="kicker kicker--on-dark mt-7">Audit Committee</p>', false);
    }

    public function test_committee_detail_shows_the_type_label_when_it_differs_from_the_committee_name(): void
    {
        $committee = Committee::factory()->published()->create([
            'name' => 'Audit & Risk Committee',
            'slug' => 'audit-risk-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertOk()
            ->assertSee('<p class="kicker kicker--on-dark mt-7">Audit Committee</p>', false);
    }

    public function test_draft_committee_detail_returns_404(): void
    {
        $committee = Committee::factory()->create(['slug' => 'draft-committee']);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertNotFound();
    }

    public function test_committee_detail_shows_the_chair_once_and_only_published_members(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Chairman',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $unpublishedMember = Person::factory()->draft()->create([
            'name' => 'Unpublished Person',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'chair', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
            $unpublishedMember->getKey() => ['role' => 'member', 'display_order' => 2],
        ]);

        $response = $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Audit Committee')
            ->assertSee('Chair of the committee')
            ->assertSee($member->name)
            ->assertDontSee('Unpublished Person');

        // The chair renders once, in the chair section — not again in the
        // members grid.
        $this->assertSame(1, substr_count((string) $response->getContent(), $chair->name));
    }

    public function test_committee_detail_members_section_is_titled_after_the_committee(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Nomination & Remuneration Committee',
            'slug' => 'nomination-remuneration-committee',
            'committee_type_id' => CommitteeType::where('name', 'Nomination & Remuneration Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Chairperson', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'nomination-remuneration-committee']))
            ->assertOk()
            ->assertSee('Nomination & Remuneration Committee Members')
            ->assertDontSee('Committee members');
    }

    public function test_committee_detail_empty_members_state_is_titled_after_the_committee(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Nomination & Remuneration Committee',
            'slug' => 'nomination-remuneration-committee',
            'committee_type_id' => CommitteeType::where('name', 'Nomination & Remuneration Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'nomination-remuneration-committee']))
            ->assertOk()
            ->assertSee('Nomination & Remuneration Committee Members')
            ->assertSee('Nomination & Remuneration Committee members are not published yet');
    }

    public function test_committee_detail_shows_the_admin_entered_members_heading_when_set(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Nomination & Remuneration Committee',
            'slug' => 'nomination-remuneration-committee',
            'committee_type_id' => CommitteeType::where('name', 'Nomination & Remuneration Committee')->firstOrFail()->getKey(),
            'members_heading' => 'NR Committee Members',
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Chairperson', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'nomination-remuneration-committee']))
            ->assertOk()
            ->assertSee('NR Committee Members')
            ->assertDontSee('Nomination & Remuneration Committee Members');
    }

    public function test_committee_form_saves_the_members_heading(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Nomination & Remuneration Committee',
                'slug' => 'nomination-remuneration-committee',
                'committee_type_id' => CommitteeType::where('name', 'Nomination & Remuneration Committee')->firstOrFail()->getKey(),
                'members_heading' => 'NR Committee Members',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'NR Committee Members',
            Committee::query()->where('slug', 'nomination-remuneration-committee')->sole()->members_heading,
        );
    }

    public function test_committee_detail_shows_the_admin_entered_chair_heading_when_set(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Director',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_heading' => 'Chairman of the Committee',
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Chairman', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Chairman of the Committee')
            ->assertSee('Chairman')
            ->assertDontSee('Chair of the committee');
    }

    public function test_committee_form_saves_the_chair_heading(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'chair_heading' => 'Chairman of the Committee',
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'Chairman of the Committee',
            Committee::query()->where('slug', 'audit-committee')->sole()->chair_heading,
        );
    }

    public function test_committee_form_stores_the_chair_title_from_the_chair_title_field(): void
    {
        $chair = Person::factory()->published()->board()->create([
            'name' => 'Chair Person',
            'position_title' => 'Managing Director',
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'chair_person_id' => $chair->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        // The Chair title field defaults to Chairperson, and that is the
        // title stored on the chair's membership row.
        $this->assertSame(
            'Chairperson',
            $committee->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );

        // A free-text title is stored exactly as typed: the chair's
        // title is the admin's words, not a fixed list.
        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->fillForm(['chair_title' => 'Chairman'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'Chairman',
            $committee->fresh()->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );

        $committee->update(['publication_status' => PublicationStatus::Published->value]);

        $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Chairman');
    }

    public function test_committee_detail_without_a_published_chair_shows_no_chair_section(): void
    {
        $draftChair = Person::factory()->draft()->create([
            'name' => 'Draft Chairperson',
            'position_title' => 'Chairman',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Risk Committee',
            'slug' => 'risk-committee',
            'committee_type_id' => CommitteeType::where('name', 'Investment & Risk Management Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $draftChair->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'risk-committee']))
            ->assertOk()
            ->assertDontSee('Chair of the committee')
            ->assertDontSee('Draft Chairperson');
    }

    public function test_committee_detail_shows_each_members_admin_entered_role(): void
    {
        $chair = Person::factory()->published()->board()->create([
            'name' => 'Chair Person',
            'position_title' => 'Director',
        ]);
        $member = Person::factory()->published()->board()->create([
            'name' => 'Member Person',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);
        $committee->members()->attach([
            $chair->getKey() => ['role' => 'Convenor', 'display_order' => 0],
            $member->getKey() => ['role' => 'Member of the Committee', 'display_order' => 1],
        ]);

        // The chair's role is whatever the admin typed — never a
        // hardcoded "Chairperson".
        $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Convenor')
            ->assertSee('Member of the Committee')
            ->assertDontSee('Chairperson');
    }

    public function test_committee_form_saves_member_roles_and_adds_the_chair_with_the_chair_title(): void
    {
        $chair = Person::factory()->published()->board()->create(['name' => 'Chair Person']);
        $member = Person::factory()->published()->board()->create(['name' => 'Member Person']);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'chair_person_id' => $chair->getKey(),
                'members' => [
                    ['person_id' => $member->getKey(), 'role' => 'Convenor', 'display_order' => 1],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        $this->assertSame(
            'Convenor',
            $committee->members()->where('people.id', $member->getKey())->firstOrFail()->pivot->role,
        );
        // Choosing a chair adds them to the members with the title from
        // the Chair title field, which defaults to Chairperson.
        $this->assertSame(
            'Chairperson',
            $committee->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );
    }

    public function test_non_board_published_people_can_be_chair_and_members(): void
    {
        $chair = Person::factory()->published()->create(['name' => 'Outside Chair']);
        $member = Person::factory()->published()->create(['name' => 'Outside Member']);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'chair_person_id' => $chair->getKey(),
                'members' => [
                    ['person_id' => $member->getKey(), 'role' => 'Member', 'display_order' => 0],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        $this->assertSame($chair->getKey(), $committee->chair_person_id);
        $this->assertSame(
            'Member',
            $committee->members()->where('people.id', $member->getKey())->firstOrFail()->pivot->role,
        );
        $this->assertSame(
            'Chairperson',
            $committee->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );
    }

    public function test_chair_title_can_be_changed_from_the_committee_form(): void
    {
        $chair = Person::factory()->published()->board()->create([
            'name' => 'Chair Person',
            'position_title' => 'Managing Director',
        ]);

        // Membership edits are blocked once a committee is published,
        // so the title is changed while the committee is still a draft.
        $committee = Committee::factory()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);
        $committee->members()->attach($chair->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->fillForm([
                'chair_title' => 'Member',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'Member',
            $committee->fresh()->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );

        $committee->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();

        $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Managing Director')
            ->assertDontSee('Chairperson');
    }

    public function test_edit_form_member_rows_do_not_repeat_the_order_instructions(): void
    {
        $committee = Committee::factory()->create(['name' => 'Audit Committee']);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        // The order explanation lives once on the members list, not on every
        // row, and there is no editable order number to be overwritten.
        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->assertDontSee('exactly as typed')
            ->assertDontSee('numbers follow the row order')
            ->assertSee('Drag rows to reorder');
    }

    public function test_choosing_a_chair_adds_the_chair_row_only_on_save(): void
    {
        $chair = Person::factory()->published()->board()->create(['name' => 'Chair Person']);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $component = Livewire::test(CreateCommittee::class)
            ->set('data.chair_person_id', $chair->getKey());

        $members = collect($component->get('data.members'))
            ->pluck('person_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->assertSame([], $members);

        $component
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        $this->assertSame(
            'Chairperson',
            $committee->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );
    }

    public function test_member_order_follows_the_row_sequence_not_the_typed_numbers(): void
    {
        $first = Person::factory()->published()->board()->create(['name' => 'First Person']);
        $second = Person::factory()->published()->board()->create(['name' => 'Second Person']);

        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('name', 'Audit Committee')->firstOrFail()->getKey(),
                'members' => [
                    ['person_id' => $second->getKey(), 'role' => 'Member', 'display_order' => 7],
                    ['person_id' => $first->getKey(), 'role' => 'Member', 'display_order' => 3],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        $this->assertSame(0, (int) $committee->members()->where('people.id', $second->getKey())->firstOrFail()->pivot->display_order);
        $this->assertSame(1, (int) $committee->members()->where('people.id', $first->getKey())->firstOrFail()->pivot->display_order);
    }

    public function test_navigation_badge_counts_committees_awaiting_approval(): void
    {
        $this->assertNull(CommitteeResource::getNavigationBadge());

        $approver = User::factory()->create();

        Committee::factory()->create(['slug' => 'badge-committee']);
        // A real approval stamps both fields (see isApproved()): an
        // approved_by without an approved_at is not approved, so it
        // still counts as awaiting.
        Committee::factory()->create(['slug' => 'badge-committee-approved', 'approved_by' => $approver->getKey(), 'approved_at' => now()]);

        $this->assertSame('1', CommitteeResource::getNavigationBadge());
        $this->assertSame('1 committee waiting for approval', CommitteeResource::getNavigationBadgeTooltip());
    }
}
