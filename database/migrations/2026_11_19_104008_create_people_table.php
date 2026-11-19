<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structured leadership records.
     *
     * A Person is published as part of the leadership module only. There is no
     * free-form page builder here: name, role, type, biography, image and
     * order are the complete public contract.
     */
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 150);
            $table->string('position_title', 150);
            $table->string('leadership_type', 32)->default('board');
            $table->text('bio')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();

            $table->unsignedInteger('display_order')->default(0);
            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
            $table->index(['leadership_type', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
