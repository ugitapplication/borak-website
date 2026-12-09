<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Project-form rebuild: a project type, an optional Overview tagline,
     * dedicated Unit size / Road size facts, and the land field set.
     *
     * MySQL safety: additive columns only — no foreign keys, no indexes,
     * no column drops — so it cannot hit MySQL error 1553, and the
     * hasColumn guards make it safe to re-run after a half-applied
     * failure (MySQL DDL auto-commits). Every column is nullable or has a
     * default, so existing rows stay valid. No stored value is rewritten.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'type')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('type', 16)->default('apartment')->after('category_id');
            });
        }

        if (! Schema::hasColumn('projects', 'tagline')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('tagline')->nullable()->after('short_description');
            });
        }

        if (! Schema::hasColumn('projects', 'unit_size_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('unit_size_value', 10, 2)->nullable()->after('land_area_unit');
            });
        }

        if (! Schema::hasColumn('projects', 'unit_size_unit')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('unit_size_unit', 16)->nullable()->default('sqft')->after('unit_size_value');
            });
        }

        if (! Schema::hasColumn('projects', 'road_size_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('road_size_value', 8, 2)->nullable()->after('unit_size_unit');
            });
        }

        if (! Schema::hasColumn('projects', 'road_size_unit')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('road_size_unit', 16)->nullable()->default('ft')->after('road_size_value');
            });
        }

        if (! Schema::hasColumn('projects', 'plot_no')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('plot_no', 100)->nullable()->after('road_size_unit');
            });
        }

        if (! Schema::hasColumn('projects', 'land_type')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('land_type', 100)->nullable()->after('plot_no');
            });
        }

        if (! Schema::hasColumn('projects', 'facing')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('facing', 100)->nullable()->after('land_type');
            });
        }

        if (! Schema::hasColumn('projects', 'price_per_katha')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('price_per_katha', 12, 2)->nullable()->after('facing');
            });
        }

        if (! Schema::hasColumn('projects', 'deed_mutation_status')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('deed_mutation_status', 100)->nullable()->after('price_per_katha');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = [
            'type',
            'tagline',
            'unit_size_value',
            'unit_size_unit',
            'road_size_value',
            'road_size_unit',
            'plot_no',
            'land_type',
            'facing',
            'price_per_katha',
            'deed_mutation_status',
        ];

        $existing = array_values(array_filter(
            $columns,
            static fn (string $column): bool => Schema::hasColumn('projects', $column),
        ));

        if ($existing !== []) {
            Schema::table('projects', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
