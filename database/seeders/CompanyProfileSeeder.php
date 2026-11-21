<?php

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Models\CompanyProfile;
use App\Support\Revisions\CompanyProfileBaseline;
use Illuminate\Database\Seeder;

/**
 * Seeds the verified BORAK company profile.
 *
 * Only facts already recorded in the project brief are used. Mission, vision,
 * values and claims are intentionally left empty: they must be supplied and
 * verified by the company before publication.
 */
class CompanyProfileSeeder extends Seeder
{
    public function run(): void
    {
        $profile = CompanyProfile::query()->first() ?? new CompanyProfile;

        $profile->fill([
            'eyebrow' => 'Company profile',
            'heading' => 'A real estate developer in Bangladesh',
            'intro' => 'BORAK has been active in Bangladesh since its incorporation in 1991. This profile records the company’s verified history and corporate details.',
            'about' => implode('', [
                '<p>BORAK was incorporated on 18 August 1991 and began commercial operations in 1996. On 28 August 2010 the company became a public limited company.</p>',
                '<p>The company’s head office is at Unique Trade Centre, The Westin Dhaka. Its ready-mix concrete operations are based at Patira-Khilkhet in Dhaka and Nilnagar-Konabari in Gazipur.</p>',
            ]),
            'history_intro' => 'Verified milestones in the company’s history.',
            'milestones' => [
                [
                    'year' => '1991',
                    'title' => 'Incorporated',
                    'description' => 'BORAK was incorporated on 18 August 1991.',
                ],
                [
                    'year' => '1996',
                    'title' => 'Commercial operations',
                    'description' => 'The company began commercial operations.',
                ],
                [
                    'year' => '2010',
                    'title' => 'Public limited company',
                    'description' => 'BORAK became a public limited company on 28 August 2010.',
                ],
            ],
            'mission' => null,
            'vision' => null,
            'values' => [],
            'founded_on' => '1991-08-18',
            'commercial_operations_year' => 1996,
            'public_company_since' => '2010-08-28',
            'head_office' => 'Unique Trade Centre, The Westin Dhaka',
            'registered_address' => null,
            'meta_title' => 'Company profile | BORAK',
            'meta_description' => 'BORAK is a real estate developer in Bangladesh. Incorporated in 1991, with commercial operations from 1996 and public limited company status since 2010.',
            'canonical_url' => null,
            'og_image_media_id' => null,
            'publication_status' => PublicationStatus::Published->value,
            'published_at' => now(),
        ]);

        $profile->save();

        // Seeded content exists before editorial governance starts, so give
        // it the same immutable baseline as any pre-existing record.
        app(CompanyProfileBaseline::class)->ensure($profile);
    }
}
