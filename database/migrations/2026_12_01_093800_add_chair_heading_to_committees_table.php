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
        // Same shape as members_heading, whose DDL was proven on real
        // MySQL 8.0.46.
        Schema::table('committees', function (Blueprint $table) {
            $table->string('chair_heading', 150)->nullable()->after('members_heading');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('committees', function (Blueprint $table) {
            $table->dropColumn('chair_heading');
        });
    }
};
