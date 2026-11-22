<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The single document library for Investor Relations and Governance.
     *
     * One table, category-driven: financial statements, annual reports,
     * AGM/EGM papers, dividends, shareholding, IPO, disclosures, policies
     * and notices are all rows here — never a second document system.
     * A document is only downloadable publicly once it is published; the
     * file itself lives in the Media Library (category "document").
     */
    public function up(): void
    {
        Schema::create('investor_documents', function (Blueprint $table): void {
            $table->id();

            $table->string('title', 255);
            $table->string('category', 32)->index();
            $table->string('period_label', 100)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();

            // Default is public download once published (decision Q4).
            // When true, only a signed-in user may download the file.
            $table->boolean('is_gated')->default(false);

            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // Maker-checker: who approved this document for publication.
            // Publication is blocked until approved_by is set by someone
            // other than the author (see MakerCheckerGate).
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
            $table->index(['category', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investor_documents');
    }
};
