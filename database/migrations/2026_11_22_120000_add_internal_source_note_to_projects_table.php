<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Internal note recording where a project's details came from
     * (e.g. "Source: https://borakbd.com/projects.html — name only;
     * details to be supplied by Sales").
     *
     * Admin-only: never rendered publicly. Added in Phase 0 so seeded
     * projects carry a verifiable source instead of invented specs
     * (plan §3.7, seed rule 2).
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->text('internal_source_note')->nullable()->after('canonical_url');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('internal_source_note');
        });
    }
};
