<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('investor_documents') || ! Schema::hasTable('investor_document_types')) {
            return;
        }

        $columns = ['fiscal_year_start', 'period_type', 'document_date', 'summary', 'meeting_no', 'meeting_date', 'login_process_url'];
        $existing = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn('investor_documents', $column),
        ));

        if ($existing === []) {
            return;
        }

        $governanceTypeIds = DB::table('investor_document_types')
            ->where('scope', 'governance')
            ->pluck('id');

        if ($governanceTypeIds->isEmpty()) {
            return;
        }

        DB::table('investor_documents')
            ->whereIn('type_id', $governanceTypeIds)
            ->update(array_fill_keys($existing, null));
    }

    public function down(): void
    {
        // Data cleanup: the cleared values are unrestorable.
    }
};
