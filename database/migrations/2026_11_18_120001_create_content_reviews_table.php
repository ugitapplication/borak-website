<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable review decisions tied to the exact revision they concern.
     * Publication state is intentionally absent here; this table records
     * editorial review only.
     */
    public function up(): void
    {
        Schema::create('content_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('content_revisions')->restrictOnDelete();
            $table->morphs('reviewable');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 32);
            $table->text('comments')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['reviewable_type', 'reviewable_id', 'created_at'], 'content_reviews_record_created_idx');
            $table->index('decision', 'content_reviews_decision_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reviews');
    }
};
