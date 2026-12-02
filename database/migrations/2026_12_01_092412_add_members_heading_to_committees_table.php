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
        // Plain nullable column — no index, no foreign key, a single
        // statement, so there is no MySQL ordering or subquery trap here.
        Schema::table('committees', function (Blueprint $table) {
            $table->string('members_heading', 150)->nullable()->after('charter');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('committees', function (Blueprint $table) {
            $table->dropColumn('members_heading');
        });
    }
};
