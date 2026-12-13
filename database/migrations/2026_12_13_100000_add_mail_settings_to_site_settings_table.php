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
            if (! Schema::hasColumn('site_settings', 'mail_host')) {
                $table->string('mail_host')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_port')) {
                $table->unsignedSmallInteger('mail_port')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_encryption')) {
                $table->string('mail_encryption')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_username')) {
                $table->string('mail_username')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_password')) {
                $table->text('mail_password')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_from_address')) {
                $table->string('mail_from_address')->nullable();
            }

            if (! Schema::hasColumn('site_settings', 'mail_from_name')) {
                $table->string('mail_from_name')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'mail_host',
                'mail_port',
                'mail_encryption',
                'mail_username',
                'mail_password',
                'mail_from_address',
                'mail_from_name',
            ]);
        });
    }
};
