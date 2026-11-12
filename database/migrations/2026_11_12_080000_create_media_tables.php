<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('disk');
            $table->string('path');
            $table->string('visibility', 16)->default('private')->index(); // public|private
            $table->string('category', 16); // image|document
            $table->string('original_name');
            $table->string('extension', 16);
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->char('checksum', 64)->index();
            $table->string('title')->nullable();
            $table->string('alt_text')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['disk', 'path']);
            $table->index('mime_type');
            $table->index('uploaded_by');
        });

        Schema::create('media_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('referenceable_type');
            $table->unsignedBigInteger('referenceable_id');
            $table->string('reference_field')->default('');
            $table->timestamps();

            $table->unique(
                ['media_id', 'referenceable_type', 'referenceable_id', 'reference_field'],
                'media_references_unique',
            );
            $table->index(['referenceable_type', 'referenceable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_references');
        Schema::dropIfExists('media');
    }
};
