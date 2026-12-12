<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The meeting facts an AGM/EGM record carries, so the public
     * meetings page can render one row per meeting instead of a flat
     * file list: the meeting number and date printed on the notice, a
     * second file role for the notice itself, and the optional online
     * login link. All nullable: rows filed before this change keep
     * working and fall back to the document title and date on the
     * public table.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('investor_documents', 'meeting_no')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->string('meeting_no', 100)->nullable()->after('title');
            });
        }

        if (! Schema::hasColumn('investor_documents', 'meeting_date')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->date('meeting_date')->nullable()->after('document_date');
            });
        }

        if (! Schema::hasColumn('investor_documents', 'notice_media_id')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->foreignId('notice_media_id')->nullable()->after('media_id')->constrained('media')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('investor_documents', 'login_process_url')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->string('login_process_url', 2048)->nullable()->after('meeting_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('investor_documents', 'login_process_url')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->dropColumn('login_process_url');
            });
        }

        if (Schema::hasColumn('investor_documents', 'notice_media_id')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('notice_media_id');
            });
        }

        if (Schema::hasColumn('investor_documents', 'meeting_date')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->dropColumn('meeting_date');
            });
        }

        if (Schema::hasColumn('investor_documents', 'meeting_no')) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->dropColumn('meeting_no');
            });
        }
    }
};
