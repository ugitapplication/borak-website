<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The pages.status ENUM was created without 'changed', but the
     * Changed-status feature (HandlesPendingEdits) sets a published page
     * to 'changed' when it is edited. MySQL rejects that value with
     * "Data truncated for column 'status'" (SQLSTATE 01000 / 1265), so
     * saving a published page in admin 500s. Add 'changed' to the ENUM.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->enum('status', ['draft', 'scheduled', 'published', 'changed'])
                ->default('draft')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // A Changed page is live — its pending edits are only waiting.
        // Rolling back keeps it live as Published.
        DB::table('pages')
            ->where('status', 'changed')
            ->update(['status' => 'published']);

        Schema::table('pages', function (Blueprint $table): void {
            $table->enum('status', ['draft', 'scheduled', 'published'])
                ->default('draft')
                ->change();
        });
    }
};
