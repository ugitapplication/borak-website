<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('site_settings', 'investor_contact_name')) {
                $table->string('investor_contact_name')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'investor_contact_designation')) {
                $table->string('investor_contact_designation')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'investor_email')) {
                $table->string('investor_email')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'investor_phone')) {
                $table->string('investor_phone')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'investor_contact_name',
                'investor_contact_designation',
                'investor_email',
                'investor_phone',
            ]);
        });
    }
};
