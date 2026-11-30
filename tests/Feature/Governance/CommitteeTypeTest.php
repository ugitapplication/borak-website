<?php

namespace Tests\Feature\Governance;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\CommitteeTypes\Pages\CreateCommitteeType;
use App\Filament\Resources\CommitteeTypes\Pages\EditCommitteeType;
use App\Filament\Resources\CommitteeTypes\Pages\ListCommitteeTypes;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class CommitteeTypeTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_create_a_committee_type(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommitteeType::class)
            ->fillForm([
                'name' => 'Risk Committee',
                'slug' => 'risk',
                'description' => 'Oversees risk.',
                'sort_order' => 35,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $type = CommitteeType::query()->where('slug', 'risk')->sole();

        $this->assertSame('Risk Committee', $type->name);
        $this->assertSame(35, $type->sort_order);
    }

    public function test_renaming_a_type_updates_the_governance_page(): void
    {
        $type = CommitteeType::factory()->create([
            'name' => 'Risk Committee',
            'slug' => 'risk',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Risk Committee',
            'slug' => 'risk-committee',
            'committee_type_id' => $type->getKey(),
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditCommitteeType::class, ['record' => $type->getRouteKey()])
            ->fillForm([
                'name' => 'Risk & Compliance Committee',
                'slug' => 'risk',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertSee('Risk & Compliance Committee');
    }

    public function test_a_type_in_use_cannot_be_deleted(): void
    {
        $type = CommitteeType::factory()->create([
            'name' => 'Used Type',
            'slug' => 'used-type',
        ]);

        Committee::factory()->create([
            'name' => 'Used Type Committee',
            'slug' => 'used-type-committee',
            'committee_type_id' => $type->getKey(),
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListCommitteeTypes::class)
            ->callTableAction('delete', $type)
            ->assertNotified('This type is in use');

        $this->assertDatabaseHas('committee_types', ['slug' => 'used-type']);
    }

    public function test_only_a_published_board_member_can_chair_a_committee(): void
    {
        $executive = Person::factory()->published()->create([
            'name' => 'Executive Person',
            'leadership_group_id' => LeadershipGroup::where('slug', 'executive')->firstOrFail()->getKey(),
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'New Committee',
                'slug' => 'new-committee',
                'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
                'chair_person_id' => $executive->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['chair_person_id']);

        $this->assertDatabaseMissing('committees', ['name' => 'New Committee']);

        $boardMember = Person::factory()->published()->board()->create([
            'name' => 'Board Person',
        ]);

        Livewire::test(CreateCommittee::class)
            ->fillForm([
                'name' => 'New Committee',
                'slug' => 'new-committee',
                'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
                'chair_person_id' => $boardMember->getKey(),
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('committees', ['name' => 'New Committee']);
    }
}
