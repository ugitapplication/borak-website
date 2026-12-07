<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Two-tier approval model (audit §2.7): the opt-in "requires review"
     * flag gates a record into the Submit → Approve flow, and the
     * approved_by/at stamp records an approver-publish. Both are plain
     * columns with defaults — no computed values, no subqueries — so the
     * migration is re-runnable after a half-applied failure.
     */
    public function up(): void
    {
        foreach (['pages', 'projects', 'people'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                if (! Schema::hasColumn($table->getTable(), 'requires_review')) {
                    $table->boolean('requires_review')->default(false);
                }

                if (! Schema::hasColumn($table->getTable(), 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn($table->getTable(), 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'projects', 'people'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                if (Schema::hasColumn($table->getTable(), 'approved_by')) {
                    $table->dropForeign(['approved_by']);
                    $table->dropColumn('approved_by');
                }

                if (Schema::hasColumn($table->getTable(), 'approved_at')) {
                    $table->dropColumn('approved_at');
                }

                if (Schema::hasColumn($table->getTable(), 'requires_review')) {
                    $table->dropColumn('requires_review');
                }
            });
        }
    }
};
