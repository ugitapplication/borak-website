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
        Schema::table('site_settings', function (Blueprint $table) {
            // The WhatsApp line is a separate sales channel from the
            // voice hotline on most desks, so it gets its own field
            // instead of overloading the primary phone.
            $table->string('whatsapp_number', 50)->nullable()->after('primary_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('whatsapp_number');
        });
    }
};
