<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
            $table->date('appointed_on')->nullable()->after('display_order');
            $table->text('other_appointments')->nullable()->after('bio');
        });

        $this->backfillSlugs();

        Schema::table('people', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'appointed_on', 'other_appointments']);
        });
    }

    /**
     * Give every existing record a slug from its name. The public detail
     * page is addressed by slug, so a record without one is unreachable.
     * Collisions take a numeric suffix, in name order, so the backfill is
     * deterministic on every database.
     */
    private function backfillSlugs(): void
    {
        $taken = DB::table('people')
            ->whereNotNull('slug')
            ->pluck('slug')
            ->all();

        $people = DB::table('people')
            ->select(['id', 'name'])
            ->whereNull('slug')
            ->orderBy('id')
            ->get();

        foreach ($people as $person) {
            $base = Str::slug((string) $person->name);
            $base = $base !== '' ? $base : 'director';

            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $taken, true)) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $taken[] = $slug;

            DB::table('people')->where('id', $person->id)->update(['slug' => $slug]);
        }
    }
};
