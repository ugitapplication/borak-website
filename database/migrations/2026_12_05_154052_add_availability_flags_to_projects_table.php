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
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'is_for_sale')) {
                $table->boolean('is_for_sale')->default(false)->after('is_featured');
            }

            if (! Schema::hasColumn('projects', 'is_for_rent')) {
                $table->boolean('is_for_rent')->default(false)->after('is_for_sale');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $columns = array_filter(
                ['is_for_sale', 'is_for_rent'],
                fn (string $column): bool => Schema::hasColumn('projects', $column),
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
