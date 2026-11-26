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
        Schema::table('media', function (Blueprint $table) {
            // Whether the image actually uses transparency. A logo or
            // graphic with an alpha channel renders differently from a
            // photograph: no blurred placeholder may sit behind it (the
            // placeholder shows through the transparent pixels as a
            // smeared box) and it must never be cover-cropped. Detected
            // at upload by MediaStorageService; existing records are
            // backfilled by the media:backfill-alpha command.
            $table->boolean('has_alpha')->default(false)->after('height');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('has_alpha');
        });
    }
};
