<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            // Dedicated inbox for website enquiries, separate from the
            // public contact address in primary_email. Nullable so
            // existing installs keep working: when blank, enquiries fall
            // back to primary_email.
            $table->string('enquiry_email', 255)->nullable()->after('primary_email');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('enquiry_email');
        });
    }
};
