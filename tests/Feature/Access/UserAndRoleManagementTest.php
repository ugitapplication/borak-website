<?php

namespace Tests\Feature\Access;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class UserAndRoleManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_super_admin_can_create_a_user_with_a_role(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'New Editor',
                'email' => 'new-editor@example.com',
                'password' => 'Secure-Password-1!',
                'password_confirmation' => 'Secure-Password-1!',
                'is_active' => true,
                'roles' => [Roles::EDITOR],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'new-editor@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole(Roles::EDITOR));
        $this->assertTrue($user->is_active);
        $this->assertNotSame('Secure-Password-1!', $user->password);
    }

    public function test_super_admin_can_update_a_user_and_its_roles(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $target = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm([
                'name' => 'Updated Viewer',
                'is_active' => false,
                'roles' => [Roles::VIEWER],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $target->refresh();

        $this->assertSame('Updated Viewer', $target->name);
        $this->assertFalse($target->is_active);
        $this->assertTrue($target->hasRole(Roles::VIEWER));
        $this->assertFalse($target->hasRole(Roles::EDITOR));
    }

    public function test_administrator_cannot_assign_the_super_admin_role_through_the_form(): void
    {
        $administrator = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($administrator);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Escalated User',
                'email' => 'escalated@example.com',
                'password' => 'Secure-Password-1!',
                'password_confirmation' => 'Secure-Password-1!',
                'is_active' => true,
                'roles' => [Roles::SUPER_ADMIN],
            ])
            ->call('create')
            ->assertHasFormErrors(['roles.0']);

        $this->assertDatabaseMissing('users', ['email' => 'escalated@example.com']);
    }

    public function test_last_super_admin_cannot_remove_their_own_super_admin_role(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        Livewire::test(EditUser::class, ['record' => $superAdmin->getRouteKey()])
            ->fillForm(['roles' => [Roles::ADMINISTRATOR]])
            ->call('save')
            ->assertForbidden();

        $this->assertTrue($superAdmin->fresh()->hasRole(Roles::SUPER_ADMIN));
    }

    public function test_super_admin_can_create_a_role_with_permissions(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'auditor',
                'user_permissions' => [Permissions::USERS_VIEW],
                'role_permissions' => [Permissions::ROLES_VIEW],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::findByName('auditor');

        $this->assertTrue($role->hasPermissionTo(Permissions::USERS_VIEW));
        $this->assertTrue($role->hasPermissionTo(Permissions::ROLES_VIEW));
    }

    public function test_super_admin_can_update_role_permissions(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $role = Role::create(['name' => 'auditor']);
        $role->syncPermissions([Permissions::USERS_VIEW]);

        $this->actingAs($superAdmin);

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm([
                'name' => 'auditor',
                'user_permissions' => [Permissions::USERS_VIEW, Permissions::USERS_UPDATE],
                'role_permissions' => [],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($role->fresh()->hasPermissionTo(Permissions::USERS_UPDATE));
    }

    public function test_renaming_a_role_keeps_permissions_from_every_group(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $role = Role::create(['name' => 'auditor']);
        $role->syncPermissions([
            Permissions::USERS_VIEW,
            Permissions::PROJECTS_VIEW,
            Permissions::ENQUIRIES_VIEW,
            Permissions::COMMITTEES_VIEW,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['name' => 'senior-auditor'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $role->fresh();

        $this->assertSame('senior-auditor', $fresh->name);
        $this->assertTrue($fresh->hasPermissionTo(Permissions::USERS_VIEW));
        $this->assertTrue($fresh->hasPermissionTo(Permissions::PROJECTS_VIEW));
        $this->assertTrue($fresh->hasPermissionTo(Permissions::ENQUIRIES_VIEW));
        $this->assertTrue($fresh->hasPermissionTo(Permissions::COMMITTEES_VIEW));
    }

    public function test_super_admin_can_create_a_role_with_permissions_from_any_group(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'sales-lead',
                'project_permissions' => [Permissions::PROJECTS_VIEW, Permissions::PROJECTS_UPDATE],
                'enquiry_permissions' => [Permissions::ENQUIRIES_VIEW],
                'committee_permissions' => [Permissions::COMMITTEES_VIEW],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::findByName('sales-lead');

        $this->assertTrue($role->hasPermissionTo(Permissions::PROJECTS_VIEW));
        $this->assertTrue($role->hasPermissionTo(Permissions::PROJECTS_UPDATE));
        $this->assertTrue($role->hasPermissionTo(Permissions::ENQUIRIES_VIEW));
        $this->assertTrue($role->hasPermissionTo(Permissions::COMMITTEES_VIEW));
    }

    public function test_roles_list_collapses_long_permission_lists_behind_an_expand_toggle(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $role = Role::create(['name' => 'auditor']);
        $role->syncPermissions([
            Permissions::USERS_VIEW,
            Permissions::PROJECTS_VIEW,
            Permissions::ENQUIRIES_VIEW,
            Permissions::COMMITTEES_VIEW,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ListRoles::class)
            ->assertSee('Show all 4 permissions');
    }

    public function test_role_view_groups_permissions_by_area(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $role = Role::create(['name' => 'auditor']);
        $role->syncPermissions([
            Permissions::USERS_VIEW,
            Permissions::PROJECTS_VIEW,
            Permissions::ENQUIRIES_VIEW,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ViewRole::class, ['record' => $role->getRouteKey()])
            ->assertSee('Users (1)')
            ->assertSee('Projects (1)')
            ->assertSee('View users')
            ->assertSee('View projects');
    }
}
