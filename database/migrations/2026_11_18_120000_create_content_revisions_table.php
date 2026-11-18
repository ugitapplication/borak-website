<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable snapshots of Pages and Projects. Rows are never updated or
     * deleted by the application; every editorial change that alters the
     * fingerprint appends a new numbered revision per record.
     */
    public function up(): void
    {
        Schema::create('content_revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisionable');
            $table->unsignedInteger('revision_number');
            $table->json('snapshot');
            $table->char('fingerprint', 64);
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('summary', 500)->nullable();
            $table->string('origin', 32)->default('save');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['revisionable_type', 'revisionable_id', 'revision_number'], 'content_revisions_record_number_unique');
            $table->index(['revisionable_type', 'revisionable_id', 'created_at'], 'content_revisions_record_created_idx');
            $table->index('fingerprint', 'content_revisions_fingerprint_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
    }
};
