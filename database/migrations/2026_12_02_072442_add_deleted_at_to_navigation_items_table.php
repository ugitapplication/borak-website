<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL safety: a single additive statement — no foreign keys,
        // no indexes, no column drops — so it cannot hit MySQL error
        // 1553, and the hasColumn guard makes it safe to re-run after a
        // half-applied failure (MySQL DDL auto-commits). Nullable
        // timestamp: existing rows are untouched.
        if (! Schema::hasColumn('navigation_items', 'deleted_at')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('navigation_items', 'deleted_at')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
