<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->json('payment_plan')->nullable()->after('specifications');
            $table->json('unit_types')->nullable()->after('payment_plan');
            $table->json('landmarks')->nullable()->after('unit_types');
            $table->string('video_url')->nullable()->after('landmarks');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['payment_plan', 'unit_types', 'landmarks', 'video_url']);
        });
    }
};
