<?php

namespace Tests\Feature\Access;

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class RolePermissionFormTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_every_permission_is_reachable_from_the_role_form(): void
    {
        // The role form offers one checkbox list per permission group, and
        // the create/edit pages merge exactly the fields listed in
        // RoleForm::PERMISSION_FIELDS before syncPermissions() replaces the
        // role's permissions. Deriving the options method from the field
        // name is exactly the convention RoleForm uses, so a group with no
        // field — or a field with no matching options method — fails loudly
        // here instead of silently dropping permissions on save.
        $offered = collect(RoleForm::PERMISSION_FIELDS)
            ->flatMap(fn (string $field): array => array_keys(
                Permissions::{Str::camel(str_replace('_permissions', '', $field)).'Options'}(),
            ));

        $this->assertSame(
            collect(Permissions::names())->sort()->values()->all(),
            $offered->sort()->values()->unique()->all(),
        );
    }

    public function test_editing_a_roles_name_preserves_governance_committee_type_and_leadership_group_permissions(): void
    {
        $role = Role::findOrCreate('Custom Approver', 'web');

        $role->syncPermissions([
            Permissions::GOVERNANCE_CONTENTS_VIEW,
            Permissions::GOVERNANCE_CONTENTS_APPROVE,
            Permissions::COMMITTEE_TYPES_VIEW,
            Permissions::COMMITTEE_TYPES_UPDATE,
            Permissions::LEADERSHIP_GROUPS_VIEW,
            Permissions::LEADERSHIP_GROUPS_DELETE,
            Permissions::PAGES_VIEW,
        ]);

        $this->actingAs($this->userWithRole(Roles::SUPER_ADMIN));

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['name' => 'Renamed Approver'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Renamed Approver', $role->fresh()->name);

        foreach ([
            Permissions::GOVERNANCE_CONTENTS_VIEW,
            Permissions::GOVERNANCE_CONTENTS_APPROVE,
            Permissions::COMMITTEE_TYPES_VIEW,
            Permissions::COMMITTEE_TYPES_UPDATE,
            Permissions::LEADERSHIP_GROUPS_VIEW,
            Permissions::LEADERSHIP_GROUPS_DELETE,
            Permissions::PAGES_VIEW,
        ] as $permission) {
            $this->assertTrue(
                $role->fresh()->hasPermissionTo($permission),
                "Expected the role to keep permission [{$permission}] after a name-only edit.",
            );
        }
    }
}
