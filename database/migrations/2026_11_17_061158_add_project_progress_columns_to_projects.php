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
        Schema::table('projects', function (Blueprint $table): void {
            $table->enum('progress_calculation_mode', ['manual', 'automatic'])
                ->default('manual')
                ->after('specifications');
            $table->unsignedTinyInteger('manual_progress_percentage')
                ->nullable()
                ->after('progress_calculation_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn(['progress_calculation_mode', 'manual_progress_percentage']);
        });
    }
};
