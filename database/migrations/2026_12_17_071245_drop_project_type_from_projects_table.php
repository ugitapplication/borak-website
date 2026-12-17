<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'type')) {
            return;
        }

        $landCategoryId = DB::table('project_categories')
            ->where('slug', 'land')
            ->value('id');

        if ($landCategoryId === null) {
            $landCategoryId = DB::table('project_categories')->insertGetId([
                'name' => 'Land',
                'slug' => 'land',
                'description' => null,
                'sort_order' => 30,
                'is_active' => true,
                'is_land' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $landCategoryIds = DB::table('project_categories')
            ->where('is_land', true)
            ->pluck('id')
            ->all();

        DB::table('projects')
            ->where('type', 'land')
            ->where(function ($query) use ($landCategoryIds): void {
                $query->whereNotIn('category_id', $landCategoryIds)
                    ->orWhereNull('category_id');
            })
            ->update(['category_id' => $landCategoryId]);

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('projects', 'type')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('type', 16)->default('apartment')->after('category_id');
            });
        }
    }
};
