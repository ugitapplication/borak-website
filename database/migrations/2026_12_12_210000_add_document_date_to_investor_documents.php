<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The date printed on the document itself, separate from the day it
     * was published on this site. The Price Sensitive hub groups by
     * calendar year, and an old notice uploaded today must still group
     * under its own year — the site publish date cannot carry that.
     * Nullable: rows without one fall back to the publish date, so
     * nothing already live changes.
     */
    public function up(): void
    {
        if (Schema::hasColumn('investor_documents', 'document_date')) {
            return;
        }

        Schema::table('investor_documents', function (Blueprint $table): void {
            $table->date('document_date')->nullable()->after('published_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('investor_documents', 'document_date')) {
            return;
        }

        Schema::table('investor_documents', function (Blueprint $table): void {
            $table->dropColumn('document_date');
        });
    }
};
