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
        Schema::create('governance_contents', function (Blueprint $table) {
            $table->id();

            // One record per public governance page; the page key is the
            // identity, so it is unique and never changes after creation.
            $table->string('page', 32)->unique();

            // The statement visitors read at the top of the page
            // (RichEditor HTML).
            $table->longText('statement')->nullable();

            // Code of Conduct only: the numbered topics, each with a title
            // and a one-line summary. Stored as a JSON list so the order
            // the admin sets is the order visitors see.
            $table->json('topics')->nullable();

            // Compliance only: the governance framework text (RichEditor
            // HTML) — the BSEC code, Companies Act and listing
            // regulations the company follows.
            $table->longText('framework_text')->nullable();

            // The document visitors download from the page: the full Code
            // of Conduct, or the compliance status document.
            $table->foreignId('document_id')->nullable()->constrained('investor_documents')->nullOnDelete();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // Maker-checker: who approved this page for publication.
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('governance_contents');
    }
};
