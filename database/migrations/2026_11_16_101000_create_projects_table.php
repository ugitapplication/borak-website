<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('project_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->nullable()->unique();
            $table->text('short_description')->nullable();
            $table->longText('detailed_description')->nullable();
            $table->string('project_status', 16)->default('upcoming');
            $table->string('publication_status', 16)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->decimal('land_area_value', 12, 2)->nullable();
            $table->string('land_area_unit', 16)->nullable();
            $table->unsignedSmallInteger('building_count')->nullable();
            $table->unsignedSmallInteger('floor_count')->nullable();
            $table->string('floor_label', 50)->nullable();
            $table->unsignedSmallInteger('basement_count')->nullable();
            $table->unsignedInteger('total_units')->nullable();
            $table->string('parking_info', 255)->nullable();
            $table->string('architect', 255)->nullable();
            $table->string('rajuk_approval_ref', 255)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('canonical_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
            $table->index('project_status');
            $table->index(['is_featured', 'display_order']);
            $table->index('display_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
