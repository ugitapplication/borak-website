<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PR #169 deleted the GovernanceContent model, but machines that
     * had edited the Code of Conduct / Compliance pages still hold
     * rows pointing at it in the four polymorphic tables. Those rows
     * can never resolve again — morphTo() throws "Class not found"
     * the moment anything touches the relation, which took down the
     * whole admin dashboard — and the model and its restorer are
     * gone, so the rows are unrestorable. Delete them.
     *
     * content_reviews runs first: its revision_id points at
     * content_revisions with restrictOnDelete, so deleting the
     * revisions first would fail on any review still referencing one.
     */
    public function up(): void
    {
        foreach ([
            'content_reviews' => 'reviewable_type',
            'content_revisions' => 'revisionable_type',
            'publication_events' => 'eventable_type',
            'media_references' => 'referenceable_type',
        ] as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)
                ->where($column, 'App\\Models\\GovernanceContent')
                ->delete();
        }
    }

    public function down(): void
    {
        // No-op: the deleted rows pointed at a model that no longer
        // exists and can never be restored.
    }
};
