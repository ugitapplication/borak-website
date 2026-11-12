<?php

namespace Tests\Feature\Console;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class AssignSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_it_promotes_an_existing_user_once(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('cms:assign-super-admin', ['email' => 'owner@example.com'])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole(Roles::SUPER_ADMIN));

        $this->artisan('cms:assign-super-admin', ['email' => 'owner@example.com'])
            ->expectsOutputToContain('already has the super_admin role')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, $user->fresh()->getRoleNames()->count());
    }

    public function test_it_refuses_unknown_email_without_creating_users(): void
    {
        $this->artisan('cms:assign-super-admin', ['email' => 'missing@example.com'])
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'missing@example.com']);
    }
}
