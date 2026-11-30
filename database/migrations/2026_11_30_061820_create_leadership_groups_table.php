<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Leadership groups (Board of Directors, Executive Management, …) as
     * admin-managed data, mirroring project_categories. The `is_board` flag
     * marks the one group whose members may chair or sit on board
     * committees; it survives a rename, unlike the old enum value.
     */
    public function up(): void
    {
        Schema::create('leadership_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_board')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leadership_groups');
    }
};
