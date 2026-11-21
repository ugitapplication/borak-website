<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add base_revision_id (canonical baseline FK) and branch_id (draft
     * generation identifier) to content_revisions for the Visual Editor
     * draft branch lifecycle.
     *
     * Existing rows get NULL for both columns; non-draft origins (create,
     * restore, review_submission) keep NULL branch_id.
     */
    public function up(): void
    {
        Schema::table('content_revisions', function (Blueprint $table): void {
            $table->foreignId('base_revision_id')->nullable()->constrained('content_revisions')->nullOnDelete()->after('author_id');
            $table->uuid('branch_id')->nullable()->index('content_revisions_branch_id_idx')->after('base_revision_id');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('content_revisions', function (Blueprint $table): void {
            $table->dropForeign(['base_revision_id']);
            $table->dropIndex('content_revisions_branch_id_idx');
            $table->dropColumn(['base_revision_id', 'branch_id']);
        });
    }
};
