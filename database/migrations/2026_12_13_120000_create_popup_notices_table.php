<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Popup notices: one notice at a time overlays the public site in a
     * modal (homepage only, or every page). The table ships empty — the
     * first real notice needs Company Secretary / board-approved text;
     * nothing here is seeded.
     */
    public function up(): void
    {
        if (Schema::hasTable('popup_notices')) {
            return;
        }

        Schema::create('popup_notices', function (Blueprint $table) {
            $table->id();

            // The heading shown at the top of the popup.
            $table->string('title', 200);
            // text | image | pdf — exactly one kind of content per notice.
            $table->string('content_type', 20)->default('text');
            // The notice text (text notices only).
            $table->longText('body')->nullable();
            // The image shown full-width (image notices only).
            $table->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            // The PDF embedded in the popup (PDF notices only).
            $table->foreignId('pdf_media_id')->nullable()->constrained('media')->nullOnDelete();
            // Optional button under the content: both parts or neither.
            $table->string('link_label', 100)->nullable();
            $table->string('link_url', 500)->nullable();
            // homepage | all_pages
            $table->string('show_on', 20)->default('homepage');
            // Optional display window; both ends are dates, inclusive.
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'is_active', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('popup_notices');
    }
};
