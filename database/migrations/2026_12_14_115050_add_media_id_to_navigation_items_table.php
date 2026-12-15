<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('navigation_items', 'media_id')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->foreignId('media_id')->nullable()->after('page_id')->constrained('media')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('navigation_items', 'media_id')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('media_id');
            });
        }
    }
};
