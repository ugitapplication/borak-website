<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A leader's public message (first person, for the homepage
     * "Message from the …" features and the leadership page) and the
     * short pull-quote line drawn from it. The biography stays the
     * third-person profile; the two are not interchangeable.
     */
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            $table->string('quote', 255)->nullable()->after('bio');
            $table->longText('message')->nullable()->after('quote');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            $table->dropColumn(['quote', 'message']);
        });
    }
};
