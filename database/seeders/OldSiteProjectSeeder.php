<?php

namespace Database\Seeders;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Models\ProjectCategory;
use Illuminate\Database\Seeder;

/**
 * Seed the projects listed on the old static site
 * (https://borakbd.com/projects.html, checked live 2026-11-22, 354 lines).
 *
 * Rules (plan §3.7 — binding):
 * - Every project is seeded as a DRAFT. Nothing is published by this seeder.
 * - Only fields stated on the old page are filled in. A field the old page
 *   does not state is left blank — never invented.
 * - Every project records its source in `internal_source_note`, visible in
 *   admin only, so Sales can verify each field before publishing.
 * - Re-running never clobbers admin-managed edits (firstOrCreate by slug).
 * - Old images are NOT imported: the old JPGs are low-resolution reference
 *   material only. New photography is a content input for Phase 2.
 */
class OldSiteProjectSeeder extends Seeder
{
    public const SOURCE_URL = 'https://borakbd.com/projects.html';

    public function run(): void
    {
        foreach ($this->projects() as $index => $project) {
            $category = ProjectCategory::query()
                ->where('slug', $project['category'])
                ->firstOrFail();

            unset($project['category']);

            Project::query()->firstOrCreate(
                ['slug' => $project['slug']],
                array_merge($project, [
                    'category_id' => $category->getKey(),
                    'publication_status' => PublicationStatus::Draft,
                    'published_at' => null,
                    'display_order' => ($index + 1) * 10,
                ]),
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function projects(): array
    {
        return [
            [
                'name' => 'Borak Park Valley',
                'slug' => 'borak-park-valley',
                'category' => 'residential',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Premium Residential Building',
                'detailed_description' => '<p>Premium residential building at 34 &amp; 36 Park Road, Baridhara, Dhaka.</p><p>Special features: almost 50% open space for green &amp; water bodies, double-height podium grand entry, lavish reception lobby, swimming pool, gymnasium, protected children play area, party lounge &amp; grand hall, rooftop garden &amp; patio.</p>',
                'address' => '34 & 36 Park Road, Baridhara, Dhaka',
                'area' => 'Baridhara',
                'city' => 'Dhaka',
                'land_area_value' => 16,
                'land_area_unit' => LandAreaUnit::Katha,
                'floor_count' => 15,
                'floor_label' => '14 storied building with 1 basement',
                'basement_count' => 1,
                'total_units' => 24,
                'parking_spaces' => 48,
                'parking_info' => '48 parking spaces',
                'architect' => 'DOORS',
                'rajuk_approval_ref' => '1262/4/46, 17-01-2012',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Park Valley). Sizes: 3190 sft & 6380 sft. Verify every field with Sales before publishing; replace the old JPGs with new photography.',
            ],
            [
                'name' => 'Borak Zahir Tower',
                'slug' => 'borak-zahir-tower',
                'category' => 'commercial',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Multistoried commercial building',
                'detailed_description' => '<p>Multistoried commercial building at 1, Kazi Nazrul Islam Avenue, Dhaka. East-facing corner plot with south side opening, directly accessible from Kazi Nazrul Islam Avenue.</p><p>Architectural design: dazzling architecture, exterior views and interior space management for business productivity. Safety: state-of-the-art building and fire safety measures. Best-in-class business features and amenities.</p>',
                'address' => '1, Kazi Nazrul Islam Avenue, Dhaka',
                'city' => 'Dhaka',
                'land_area_value' => 19.03,
                'land_area_unit' => LandAreaUnit::Katha,
                'floor_count' => 24,
                'floor_label' => '4B+20 levels',
                'basement_count' => 4,
                'parking_spaces' => 84,
                'parking_info' => '84 car parking facility; 4 layered basement',
                'architect' => 'Nusrat Jahan',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Zahir Tower). Space size 3949–8856 sft per floor; 3 high-speed lifts. The old page does not state the current status — verify with Sales whether it is ongoing or completed before publishing.',
            ],
            [
                'name' => 'Borak Biz Centre',
                'slug' => 'borak-biz-centre',
                'category' => 'commercial',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Fully Office / Commercial Building',
                'detailed_description' => '<p>Fully office / commercial building, GF+12 storied, 3749 sft (approx.) per floor.</p><p>Features: two passenger elevators, uninterrupted utility supplies, solar power support, BNBC-compliant superstructure, high thermal and sound insulation with natural anodized aluminum, modern toilet fixtures and fittings, lavish reception lobby, standard fire-fighting system on each floor as per NFPA code and RAJUK guidelines, modular emergency power supply with canopied quiet diesel generator.</p>',
                'floor_count' => 13,
                'floor_label' => 'GF+12 storied',
                'architect' => 'Ajmal Ahmed',
                'rajuk_approval_ref' => '5437 TIP',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Biz Centre). Land area and address not stated on the old page — obtain from Sales. Verify status before publishing.',
            ],
            [
                'name' => 'Unique Promenade',
                'slug' => 'unique-promenade',
                'category' => 'residential',
                'project_status' => ProjectStatus::Completed,
                'address' => 'UN Road, Baridhara',
                'area' => 'Baridhara',
                'city' => 'Dhaka',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Promenade). Status on the old page: "Completed and handed over". No sizes or specs stated — obtain from Sales before publishing.',
            ],
            [
                'name' => 'Borak Minerva',
                'slug' => 'borak-minerva',
                'category' => 'residential',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Upcoming lakeside luxurious residential project',
                'address' => 'Road 59, North Gulshan',
                'area' => 'North Gulshan',
                'city' => 'Dhaka',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Minerva). No sizes or specs stated — obtain from Sales. Leave empty fields empty; do not invent specs.',
            ],
            [
                'name' => 'At Rampura',
                'slug' => 'at-rampura',
                'category' => 'residential',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Upcoming residential complex',
                'address' => 'Beside BTV Station and Hatirjheel Lake',
                'area' => 'Rampura',
                'city' => 'Dhaka',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (listed under "At Rampura"). The real project name is not stated on the old page — confirm the name with Sales, then rename this draft.',
            ],
            [
                'name' => 'Progoti Soroni',
                'slug' => 'progoti-soroni',
                'category' => 'residential',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Upcoming community living complex',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (listed under "Progoti Soroni"). Old page: "Design & project development activities are in progress". The real project name is not stated — confirm with Sales, then rename this draft.',
            ],
            [
                'name' => 'Gulshan Main Avenue',
                'slug' => 'gulshan-main-avenue',
                'category' => 'commercial',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Proposed shopping-cum-commercial development',
                'area' => 'Gulshan',
                'city' => 'Dhaka',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (listed under "Gulshan Main Avenue"). The real project name is not stated — confirm with Sales, then rename this draft.',
            ],
            [
                'name' => 'Hatirjheel',
                'slug' => 'hatirjheel',
                'category' => 'commercial',
                'project_status' => ProjectStatus::Upcoming,
                'short_description' => 'Upcoming state-of-the-art commercial complex',
                'area' => 'Hatirjheel',
                'city' => 'Dhaka',
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (listed under "Hatirjheel"). The real project name is not stated — confirm with Sales, then rename this draft.',
            ],
            [
                'name' => 'Unique Castle',
                'slug' => 'unique-castle',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Castle). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Borak Mehnur',
                'slug' => 'borak-mehnur',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Mehnur). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Borak Lavendar',
                'slug' => 'borak-lavendar',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Borak Lavendar — spelling as on the old page). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Heights',
                'slug' => 'unique-heights',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Heights). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Acropolis',
                'slug' => 'acropolis',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Acropolis — listed twice on the old page; seeded once). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'The Westin Dhaka',
                'slug' => 'the-westin-dhaka',
                'category' => 'hospitality',
                'project_status' => ProjectStatus::Completed,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (The Westin Dhaka). This is a hotel, not a residential sale project — verify with Sales whether it belongs in the project listing at all before publishing.',
            ],
            [
                'name' => 'Banani DCC Unique Complex',
                'slug' => 'banani-dcc-unique-complex',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Banani DCC Unique Complex). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Trade Center',
                'slug' => 'unique-trade-center',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Trade Center). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'South Park',
                'slug' => 'south-park',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (South Park). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Oval',
                'slug' => 'unique-oval',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Oval). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Corner',
                'slug' => 'unique-corner',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Corner). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Garden',
                'slug' => 'unique-garden',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Garden). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Lake Side',
                'slug' => 'unique-lake-side',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Lake Side). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Lake View',
                'slug' => 'unique-lake-view',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Lake View). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Loft',
                'slug' => 'unique-loft',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Loft). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique Park View',
                'slug' => 'unique-park-view',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique Park View). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Unique View',
                'slug' => 'unique-view',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Unique View). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
            [
                'name' => 'Proposed Aloft',
                'slug' => 'proposed-aloft',
                'category' => 'hospitality',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Proposed Aloft). Proposed hotel (Aloft brand) — verify with Sales whether it belongs in the project listing before publishing.',
            ],
            [
                'name' => 'Red Crescent Borak Tower',
                'slug' => 'red-crescent-borak-tower',
                'category' => 'other',
                'project_status' => ProjectStatus::Upcoming,
                'internal_source_note' => 'Source: https://borakbd.com/projects.html (Red Crescent Borak Tower). Name only — no details stated. Category not stated; set to Other until Sales confirms. Do not publish until verified.',
            ],
        ];
    }
}
