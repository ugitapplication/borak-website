<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'borak:admin
                            {--name= : Full name of the super admin}
                            {--email= : Email address of the super admin}';

    protected $description = 'Create the first super admin user (skips when one already exists)';

    public function handle(): int
    {
        if (self::superAdminExists()) {
            $this->info('A super admin already exists. Nothing to do.');

            return self::SUCCESS;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Cannot ask for the super admin details without a terminal. Run this command interactively.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?? $this->ask('Name');

        if (! is_string($name) || trim($name) === '') {
            $this->error('Name is required.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?? $this->ask('Email address');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('A valid email address is required.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error("A user with the email [{$email}] already exists. Promote that user with `php artisan cms:assign-super-admin {$email}` instead.");

            return self::FAILURE;
        }

        $password = $this->secret('Password (at least 8 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || mb_strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => trim($name),
            'email' => $email,
            'password' => $password,
        ]);

        $user->assignRole(Roles::SUPER_ADMIN);

        $this->info("Super admin [{$email}] created.");

        return self::SUCCESS;
    }

    public static function superAdminExists(): bool
    {
        return User::role(Roles::SUPER_ADMIN)->exists();
    }
}
