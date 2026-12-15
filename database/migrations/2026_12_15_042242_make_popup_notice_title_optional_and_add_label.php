<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A popup no longer needs a title: an image-only notice (a document
     * page, an offer image) is just its image. The label is the small
     * line above the title — free text, empty when there is none — so
     * the hardcoded "Notice" eyebrow can go.
     */
    public function up(): void
    {
        if (! Schema::hasTable('popup_notices')) {
            return;
        }

        Schema::table('popup_notices', function (Blueprint $table) {
            if (Schema::hasColumn('popup_notices', 'title')) {
                $table->string('title', 200)->nullable()->change();
            }

            if (! Schema::hasColumn('popup_notices', 'label')) {
                $table->string('label', 100)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations. The title stays nullable: existing
     * title-less notices would fail a NOT NULL restore.
     */
    public function down(): void
    {
        if (! Schema::hasTable('popup_notices')) {
            return;
        }

        Schema::table('popup_notices', function (Blueprint $table) {
            if (Schema::hasColumn('popup_notices', 'label')) {
                $table->dropColumn('label');
            }
        });
    }
};
