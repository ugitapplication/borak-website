<?php

namespace Tests\Feature\Access;

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class UserManagementAuthorizationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_super_admin_has_full_access_to_access_management(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/roles')->assertOk();
        $this->assertTrue($superAdmin->can(Permissions::USERS_DELETE));
        $this->assertTrue($superAdmin->can(Permissions::ROLES_MANAGE));
    }

    public function test_administrator_can_manage_users_but_not_super_admins_or_roles(): void
    {
        $administrator = $this->userWithRole(Roles::ADMINISTRATOR);
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($administrator);

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/roles')->assertOk();
        $this->get('/admin/roles/create')->assertForbidden();
        $this->get("/admin/users/{$superAdmin->getRouteKey()}/edit")->assertForbidden();

        $this->assertFalse($administrator->can('syncRoles', [$editor, [Roles::SUPER_ADMIN]]));
        $this->assertFalse($administrator->can('update', $superAdmin));
        $this->assertTrue($administrator->can('update', $editor));
    }

    public function test_editor_cannot_access_user_or_role_management(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_viewer_has_read_only_access_and_cannot_modify_access_management(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $role = Role::findByName(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/roles')->assertForbidden();
        $this->get("/admin/roles/{$role->getRouteKey()}/edit")->assertForbidden();
        $this->assertFalse($viewer->can(Permissions::ROLES_MANAGE));
        $this->assertFalse($viewer->can(Permissions::USERS_CREATE));
    }

    public function test_unauthorized_direct_resource_access_is_rejected(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $role = Role::findByName(Roles::ADMINISTRATOR);

        $this->actingAs($editor);

        $this->get("/admin/users/{$superAdmin->getRouteKey()}")->assertForbidden();
        $this->get("/admin/roles/{$role->getRouteKey()}")->assertForbidden();
    }

    public function test_last_super_admin_cannot_be_deleted_or_deactivated(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($superAdmin);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $superAdmin));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $superAdmin));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('deactivate', $superAdmin));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('syncRoles', [$superAdmin, [Roles::ADMINISTRATOR]]));
    }

    public function test_system_roles_are_protected_from_deletion_and_super_admin_editing(): void
    {
        $superAdmin = $this->userWithRole(Roles::SUPER_ADMIN);
        $superAdminRole = Role::findByName(Roles::SUPER_ADMIN);
        $administratorRole = Role::findByName(Roles::ADMINISTRATOR);

        $this->actingAs($superAdmin);

        $this->assertFalse(Gate::forUser($superAdmin)->allows('delete', $administratorRole));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('update', $superAdminRole));

        $this->get("/admin/roles/{$superAdminRole->getRouteKey()}/edit")->assertForbidden();
    }
}
