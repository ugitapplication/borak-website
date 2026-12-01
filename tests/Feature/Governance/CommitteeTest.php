<?php

namespace Tests\Feature\Governance;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\Committees\Pages\EditCommittee;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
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

    public function test_governance_hub_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Corporate Governance')
            ->assertSee('Committees are not published yet');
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
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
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
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Audit & Risk Committee')
            ->assertSee('Audit Committee');
    }

    public function test_governance_hub_has_section_navigation_and_a_compliance_section(): void
    {
        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('#board-committees')
            ->assertSee('#policies')
            ->assertSee('#compliance')
            ->assertSee('Board of Directors')
            ->assertSee('Read the compliance statement');
    }

    public function test_committees_list_returns_200_and_lists_published_committees_only(): void
    {
        $published = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
        ]);

        Committee::factory()->create([
            'name' => 'Draft Committee Nobody Sees',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee('Draft Committee Nobody Sees');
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
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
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

    public function test_committee_detail_without_a_published_chair_shows_no_chair_section(): void
    {
        $draftChair = Person::factory()->draft()->create([
            'name' => 'Draft Chairperson',
            'position_title' => 'Chairman',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Risk Committee',
            'slug' => 'risk-committee',
            'committee_type_id' => CommitteeType::where('slug', 'investment-risk')->firstOrFail()->getKey(),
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
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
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

    public function test_committee_form_saves_member_roles_and_adds_the_chair_with_the_chairperson_role(): void
    {
        $chair = Person::factory()->published()->board()->create(['name' => 'Chair Person']);
        $member = Person::factory()->published()->board()->create(['name' => 'Member Person']);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'Audit Committee',
                'slug' => 'audit-committee',
                'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
                'chair_person_id' => $chair->getKey(),
                'members' => [
                    ['person_id' => $member->getKey(), 'role' => 'Member of the Committee', 'display_order' => 1],
                ],
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $committee = Committee::query()->where('slug', 'audit-committee')->sole();

        $this->assertSame(
            'Member of the Committee',
            $committee->members()->where('people.id', $member->getKey())->firstOrFail()->pivot->role,
        );
        $this->assertSame(
            'Chairperson',
            $committee->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );
    }

    public function test_chair_role_can_be_changed_from_the_committee_form(): void
    {
        $chair = Person::factory()->published()->board()->create(['name' => 'Chair Person']);

        // Membership edits are blocked once a committee is published,
        // so the role is changed while the committee is still a draft.
        $committee = Committee::factory()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);
        $committee->members()->attach($chair->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->fillForm([
                'members' => [
                    ['person_id' => $chair->getKey(), 'role' => 'Convenor', 'display_order' => 0],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'Convenor',
            $committee->fresh()->members()->where('people.id', $chair->getKey())->firstOrFail()->pivot->role,
        );

        $committee->forceFill([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ])->save();

        $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Convenor')
            ->assertDontSee('Chairperson');
    }

    public function test_policies_and_compliance_pages_return_200(): void
    {
        $this->get(route('governance.policies'))
            ->assertOk()
            ->assertSee('Policies are not published yet');

        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('The Corporate Governance Statement is not published yet');
    }

    public function test_navigation_badge_counts_committees_awaiting_approval(): void
    {
        $this->assertNull(CommitteeResource::getNavigationBadge());

        $approver = User::factory()->create();

        Committee::factory()->create(['slug' => 'badge-committee']);
        Committee::factory()->create(['slug' => 'badge-committee-approved', 'approved_by' => $approver->getKey()]);

        $this->assertSame('1', CommitteeResource::getNavigationBadge());
        $this->assertSame('1 committee awaiting approval', CommitteeResource::getNavigationBadgeTooltip());
    }
}
