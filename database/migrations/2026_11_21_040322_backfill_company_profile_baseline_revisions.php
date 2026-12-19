<?php

use App\Models\CompanyProfile;
use App\Support\Revisions\CompanyProfileBaseline;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Give every pre-existing company profile an immutable baseline revision.
     *
     * The baseline preserves the content that was live before mandatory
     * maker-checker governance, without approving it. Existing published
     * content therefore keeps rendering, while the next content change still
     * needs a fresh review and approval before publication.
     *
     * The model is gone with the retired module, so on a fresh install
     * (where this migration has never run) there is nothing to backfill
     * and the migration is a no-op.
     */
    public function up(): void
    {
        if (! class_exists(CompanyProfile::class, false)) {
            return;
        }

        CompanyProfile::query()
            ->orderBy('id')
            ->each(function (CompanyProfile $profile): void {
                app(CompanyProfileBaseline::class)->ensure($profile);
            });
    }

    public function down(): void
    {
        // Revision history is append-only audit data. Removing baselines here
        // could silently erase governance history, so the migration is not
        // reversible by design.
    }
};
