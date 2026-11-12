<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class AssignSuperAdmin extends Command
{
    protected $signature = 'cms:assign-super-admin
                            {email : Email address of an existing user}';

    protected $description = 'Assign the super_admin role to an existing user (idempotent)';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("No user exists with the email [{$email}]. Create the account first; this command never creates users.");

            return self::FAILURE;
        }

        if (! Role::query()->where('name', Roles::SUPER_ADMIN)->where('guard_name', 'web')->exists()) {
            $this->error('The super_admin role does not exist. Run `php artisan db:seed` first.');

            return self::FAILURE;
        }

        if ($user->hasRole(Roles::SUPER_ADMIN)) {
            $this->info("User [{$email}] already has the super_admin role.");

            return self::SUCCESS;
        }

        $user->assignRole(Roles::SUPER_ADMIN);

        $this->info("Assigned the super_admin role to [{$email}].");

        return self::SUCCESS;
    }
}
