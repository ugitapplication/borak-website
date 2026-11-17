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
        Schema::create('project_work_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->decimal('weight_percentage', 5, 2)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('project_id');
            $table->index('display_order');
        });

        Schema::create('project_progress_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('project_work_item_id')
                ->nullable()
                ->constrained('project_work_items')
                ->nullOnDelete();
            $table->string('change_type', 32);
            $table->string('work_item_name', 150)->nullable();
            $table->unsignedTinyInteger('old_progress_percentage')->nullable();
            $table->unsignedTinyInteger('new_progress_percentage')->nullable();
            $table->decimal('old_weight_percentage', 5, 2)->nullable();
            $table->decimal('new_weight_percentage', 5, 2)->nullable();
            $table->unsignedTinyInteger('old_manual_progress_percentage')->nullable();
            $table->unsignedTinyInteger('new_manual_progress_percentage')->nullable();
            $table->string('old_calculation_mode', 16)->nullable();
            $table->string('new_calculation_mode', 16)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
            $table->index('change_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_progress_histories');
        Schema::dropIfExists('project_work_items');
    }
};
