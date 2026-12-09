<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Project-level Space Size range: the smallest and largest space
     * in the project (e.g. 3000 to 3500 sq ft), plus its unit.
     *
     * Distinct from the D-6 Unit size, which is a single typical-unit
     * value. MySQL safety: additive columns only — no foreign keys,
     * no indexes, no column drops — and the hasColumn guards make it
     * safe to re-run after a half-applied failure (MySQL DDL
     * auto-commits). Every column is nullable or has a default, so
     * existing rows stay valid. No stored value is rewritten.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'space_size_min_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('space_size_min_value', 10, 2)->nullable()->after('road_size_unit');
            });
        }

        if (! Schema::hasColumn('projects', 'space_size_max_value')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->decimal('space_size_max_value', 10, 2)->nullable()->after('space_size_min_value');
            });
        }

        if (! Schema::hasColumn('projects', 'space_size_unit')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('space_size_unit', 16)->nullable()->default('sqft')->after('space_size_max_value');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = [
            'space_size_min_value',
            'space_size_max_value',
            'space_size_unit',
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
