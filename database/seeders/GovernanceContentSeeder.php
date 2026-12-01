<?php

namespace Database\Seeders;

use App\Enums\GovernanceContentPage;
use App\Enums\PublicationStatus;
use App\Models\GovernanceContent;
use Illuminate\Database\Seeder;

class GovernanceContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // One draft record per public governance page. The content stays
        // empty until the Company Secretary writes the board-approved
        // text in admin — the public pages show an honest empty state
        // until then.
        foreach (GovernanceContentPage::cases() as $page) {
            GovernanceContent::query()->firstOrCreate(
                ['page' => $page->value],
                [
                    'statement' => null,
                    'topics' => [],
                    'framework_text' => null,
                    'document_id' => null,
                    'publication_status' => PublicationStatus::Draft,
                    'published_at' => null,
                ],
            );
        }
    }
}
