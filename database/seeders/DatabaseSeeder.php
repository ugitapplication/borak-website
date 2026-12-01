<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(ProjectCategorySeeder::class);
        $this->call(LeadershipGroupSeeder::class);
        $this->call(CommitteeTypeSeeder::class);
        $this->call(GovernanceContentSeeder::class);
        $this->call(OldSiteProjectSeeder::class);
        $this->call(RedirectSeeder::class);
        $this->call(NavigationSeeder::class);
        $this->call(CorporatePagesSeeder::class);
        $this->call(HomepageSeeder::class);
        $this->call(AboutPageSeeder::class);
        $this->call(CompanyProfileSeeder::class);
    }
}
