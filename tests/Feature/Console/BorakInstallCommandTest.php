<?php

namespace Tests\Feature\Console;

use App\Models\InvestorDocumentType;
use App\Models\NavigationItem;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class BorakInstallCommandTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    public function test_update_mode_keeps_existing_data_and_seeds_reference_data(): void
    {
        $user = User::factory()->create(['email' => 'keeper@example.com']);

        $this->artisan('borak:install')
            ->expectsOutputToContain('No super admin yet. Run `php artisan borak:admin` to create one.')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'keeper@example.com']);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(5, Role::query()->count());
        $this->assertTrue(Role::query()->where('name', Roles::SUPER_ADMIN)->exists());
        $this->assertGreaterThan(0, NavigationItem::query()->count());
        $this->assertSame(11, InvestorDocumentType::query()->count());
        $this->assertGreaterThan(0, ProjectCategory::query()->count());
    }

    public function test_update_mode_is_safe_to_run_twice(): void
    {
        $this->artisan('borak:install')->assertSuccessful();

        $counts = [
            Role::query()->count(),
            NavigationItem::query()->count(),
            InvestorDocumentType::query()->count(),
        ];

        $this->artisan('borak:install')->assertSuccessful();

        $this->assertSame($counts, [
            Role::query()->count(),
            NavigationItem::query()->count(),
            InvestorDocumentType::query()->count(),
        ]);
    }

    public function test_fresh_mode_without_force_aborts_and_keeps_data(): void
    {
        User::factory()->create(['email' => 'keeper@example.com']);

        $this->artisan('borak:install', ['--fresh' => true])
            ->expectsConfirmation('This wipes ALL data in the database and installs from scratch. Are you sure?', 'no')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['email' => 'keeper@example.com']);
    }

    // The --fresh --force wipe itself is verified by running the command
    // against a copy database (see the PR body): migrate:fresh issues a
    // VACUUM, which SQLite refuses inside the transaction RefreshDatabase
    // wraps each test in, so it cannot run inside this suite.
    public function test_borak_admin_creates_the_first_super_admin(): void
    {
        $this->seedAccessControl();

        $this->artisan('borak:admin')
            ->expectsQuestion('Name', 'Borak Owner')
            ->expectsQuestion('Email address', 'owner@example.com')
            ->expectsQuestion('Password (at least 8 characters)', 'correct-horse-battery')
            ->expectsQuestion('Confirm password', 'correct-horse-battery')
            ->expectsOutputToContain('Super admin [owner@example.com] created.')
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole(Roles::SUPER_ADMIN));
        $this->assertTrue($user->isActive());
        $this->assertNotSame('correct-horse-battery', $user->password);
    }

    public function test_borak_admin_skips_when_a_super_admin_exists(): void
    {
        $this->seedAccessControl();

        $user = User::factory()->create(['email' => 'owner@example.com']);
        $user->assignRole(Roles::SUPER_ADMIN);

        $this->artisan('borak:admin')
            ->expectsOutputToContain('A super admin already exists. Nothing to do.')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->count());
    }

    public function test_borak_admin_refuses_an_email_that_already_has_a_user(): void
    {
        $this->seedAccessControl();

        User::factory()->create(['email' => 'taken@example.com']);

        $this->artisan('borak:admin')
            ->expectsQuestion('Name', 'Someone Else')
            ->expectsQuestion('Email address', 'taken@example.com')
            ->expectsOutputToContain('already exists')
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
    }

    public function test_borak_admin_refuses_a_short_password(): void
    {
        $this->seedAccessControl();

        $this->artisan('borak:admin')
            ->expectsQuestion('Name', 'Borak Owner')
            ->expectsQuestion('Email address', 'owner@example.com')
            ->expectsQuestion('Password (at least 8 characters)', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->expectsOutputToContain('at least 8 characters')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'owner@example.com']);
    }
}
