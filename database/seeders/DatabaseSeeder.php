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
        $this->call(InvestorDocumentTypeSeeder::class);
        $this->call(GovernanceContentSeeder::class);
        $this->call(OldSiteProjectSeeder::class);
        $this->call(RedirectSeeder::class);
        $this->call(CorporatePagesSeeder::class);
        $this->call(HomepageSeeder::class);
        $this->call(HeroEraBlockSeeder::class);
        $this->call(Phase3BlocksSeeder::class);
        $this->call(AboutPageSeeder::class);
        $this->call(BuyersPageSeeder::class);
        $this->call(DoorsSectionSeeder::class);
        // Navigation runs after the About page exists: the About Us menu
        // item links to that page, so the mega menu can read its
        // description for the overview rail.
        $this->call(NavigationSeeder::class);
        $this->call(CompanyProfileSeeder::class);
    }
}
