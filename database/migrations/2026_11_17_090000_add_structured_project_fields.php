<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('parking_spaces')->nullable();
            $table->date('construction_started_at')->nullable();
            $table->date('expected_completion_at')->nullable();
            $table->date('actual_completion_at')->nullable();
            $table->json('specifications')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn([
                'postal_code',
                'latitude',
                'longitude',
                'parking_spaces',
                'construction_started_at',
                'expected_completion_at',
                'actual_completion_at',
                'specifications',
            ]);
        });
    }
};
