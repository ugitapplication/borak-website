<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-only: never rendered publicly. Seeded projects carry a
     * verifiable source here instead of invented specs.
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
