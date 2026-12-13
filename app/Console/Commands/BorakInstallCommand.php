<?php

namespace App\Console\Commands;

use Database\Seeders\CommitteeTypeSeeder;
use Database\Seeders\GovernanceContentSeeder;
use Database\Seeders\InvestorDocumentTypeSeeder;
use Database\Seeders\LeadershipGroupSeeder;
use Database\Seeders\NavigationSeeder;
use Database\Seeders\ProjectCategorySeeder;
use Database\Seeders\RedirectSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;

class BorakInstallCommand extends Command
{
    protected $signature = 'borak:install
                            {--fresh : Wipe the database and install from scratch}
                            {--force : Skip confirmation prompts}
                            {--no-admin : Skip the super admin step}';

    protected $description = 'Install or update Borak: migrate, seed reference data, clear caches';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            if (! $this->confirmFreshInstall()) {
                $this->error('Fresh install aborted. Nothing was changed.');

                return self::FAILURE;
            }

            $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        } else {
            $this->call('migrate', ['--force' => (bool) $this->option('force')]);

            foreach (self::updateSeeders() as $seeder) {
                $this->call('db:seed', ['--class' => $seeder]);
            }
        }

        $this->ensureStorageLink();

        $this->call('cache:clear');
        $this->call('config:clear');

        if (! $this->createSuperAdmin()) {
            return self::FAILURE;
        }

        $this->printManualChecklist();

        $this->info('Borak is installed.');

        return self::SUCCESS;
    }

    private function confirmFreshInstall(): bool
    {
        if ($this->option('force')) {
            return true;
        }

        return $this->confirm('This wipes ALL data in the database and installs from scratch. Are you sure?');
    }

    // Reference data only: every seeder here adds missing rows and never
    // touches an existing one, so re-running on a live database is safe.
    // Content seeders are deliberately excluded — they write CMS pages,
    // blocks and projects the admin owns, and some overwrite on re-run.
    // Those run only on a fresh install, through DatabaseSeeder.
    /**
     * @return array<int, class-string>
     */
    private static function updateSeeders(): array
    {
        return [
            RolesAndPermissionsSeeder::class,
            ProjectCategorySeeder::class,
            LeadershipGroupSeeder::class,
            CommitteeTypeSeeder::class,
            InvestorDocumentTypeSeeder::class,
            GovernanceContentSeeder::class,
            RedirectSeeder::class,
            NavigationSeeder::class,
        ];
    }

    private function ensureStorageLink(): void
    {
        $link = public_path('storage');

        if (is_link($link) || file_exists($link)) {
            return;
        }

        if ($this->call('storage:link') !== self::SUCCESS) {
            $this->warn('Could not create the public/storage link. Create it with `php artisan storage:link`.');
        }
    }

    private function createSuperAdmin(): bool
    {
        if ($this->option('no-admin')) {
            return true;
        }

        if (CreateSuperAdminCommand::superAdminExists()) {
            $this->info('A super admin already exists. Skipping.');

            return true;
        }

        if (! $this->input->isInteractive() || ! $this->hasTerminal()) {
            $this->info('No super admin yet. Run `php artisan borak:admin` to create one.');

            return true;
        }

        return $this->call('borak:admin') === self::SUCCESS;
    }

    private function hasTerminal(): bool
    {
        return defined('STDIN') && stream_isatty(STDIN);
    }

    private function printManualChecklist(): void
    {
        $this->line('Still to do by hand:');
        $this->line('  - npm run build (when frontend assets changed)');
        $this->line('  - .env values (APP_URL, mail, MEDIA_MAX_FILE_SIZE)');
        $this->line('  - php.ini upload_max_filesize / post_max_size = 64M, then restart the web server');
    }
}
