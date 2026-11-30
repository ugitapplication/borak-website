<?php

namespace Tests\Feature\Company;

use App\Filament\Resources\LeadershipGroups\Pages\CreateLeadershipGroup;
use App\Filament\Resources\LeadershipGroups\Pages\EditLeadershipGroup;
use App\Filament\Resources\LeadershipGroups\Pages\ListLeadershipGroups;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class LeadershipGroupTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_administrator_can_create_a_leadership_group(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(CreateLeadershipGroup::class)
            ->fillForm([
                'name' => 'Senior Management',
                'slug' => 'senior-management',
                'description' => 'Senior managers of the company.',
                'sort_order' => 25,
                'is_active' => true,
                'is_board' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $group = LeadershipGroup::query()->where('slug', 'senior-management')->sole();

        $this->assertSame('Senior Management', $group->name);
        $this->assertSame(25, $group->sort_order);
        $this->assertFalse($group->is_board);
    }

    public function test_renaming_a_group_updates_the_public_leadership_page(): void
    {
        $group = LeadershipGroup::factory()->create([
            'name' => 'Senior Management',
            'slug' => 'senior-management',
            'sort_order' => 15,
        ]);

        Person::factory()->published()->create([
            'name' => 'Renamed Group Person',
        ])->groups()->attach($group->getKey(), [
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(EditLeadershipGroup::class, ['record' => $group->getRouteKey()])
            ->fillForm([
                'name' => 'Senior Leadership',
                'slug' => 'senior-management',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('Senior Leadership')
            ->assertDontSee('Senior Management');
    }

    public function test_a_group_in_use_cannot_be_deleted(): void
    {
        $group = LeadershipGroup::factory()->create([
            'name' => 'Used Group',
            'slug' => 'used-group',
        ]);

        Person::factory()->create([
            'name' => 'Group Member',
        ])->groups()->attach($group->getKey(), [
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ListLeadershipGroups::class)
            ->callTableAction('delete', $group)
            ->assertNotified('This group is in use');

        $this->assertDatabaseHas('leadership_groups', ['slug' => 'used-group']);
    }

    public function test_marking_a_second_group_as_board_unmarks_the_first(): void
    {
        $board = LeadershipGroup::board();

        $this->assertNotNull($board);
        $this->assertSame('board', $board->slug);

        $second = LeadershipGroup::factory()->create([
            'name' => 'New Board',
            'slug' => 'new-board',
            'is_board' => true,
        ]);

        $this->assertSame('new-board', LeadershipGroup::board()->slug);
        $this->assertFalse($board->fresh()->is_board);
        $this->assertTrue($second->fresh()->is_board);
    }

    public function test_a_person_created_without_a_group_defaults_to_the_board_group(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Default Group Person',
                'position_title' => 'Director',
                'publication_status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $person = Person::query()->where('name', 'Default Group Person')->sole();

        $this->assertSame(LeadershipGroup::board()->getKey(), $person->primaryGroup()->getKey());
        $this->assertTrue($person->isBoardMember());
    }

    public function test_deactivated_group_stays_visible_for_its_existing_people(): void
    {
        $group = LeadershipGroup::factory()->create([
            'name' => 'Old Group',
            'slug' => 'old-group',
            'is_active' => false,
        ]);

        Person::factory()->published()->create([
            'name' => 'Old Group Person',
        ])->groups()->attach($group->getKey(), [
            'designation' => null,
            'display_order' => 0,
            'is_primary' => true,
        ]);

        $this->assertSame('Old Group', Person::query()->where('name', 'Old Group Person')->sole()->typeLabel());

        $this->get('/company/leadership')
            ->assertOk()
            ->assertSee('Old Group')
            ->assertSee('Old Group Person');
    }
}
