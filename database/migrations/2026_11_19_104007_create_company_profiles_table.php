<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structured Company Profile content.
     *
     * The `/company` address is a reserved application route, so the profile
     * is a singleton record rendered through one developer-controlled
     * template rather than a CMS page. Editors change fields; they cannot
     * invent new layouts.
     */
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table): void {
            $table->id();

            $table->string('eyebrow', 120)->nullable();
            $table->string('heading', 180)->nullable();
            $table->text('intro')->nullable();

            // Sanitized rich text, rendered through the page-content boundary.
            $table->longText('about')->nullable();

            $table->text('history_intro')->nullable();
            $table->json('milestones')->nullable();

            $table->text('mission')->nullable();
            $table->text('vision')->nullable();
            $table->json('values')->nullable();

            // Verified corporate facts. Each renders only when present.
            $table->date('founded_on')->nullable();
            $table->unsignedSmallInteger('commercial_operations_year')->nullable();
            $table->date('public_company_since')->nullable();
            $table->string('head_office', 255)->nullable();
            $table->text('registered_address')->nullable();

            $table->string('meta_title', 60)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->foreignId('og_image_media_id')->nullable()->constrained('media')->nullOnDelete();

            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['publication_status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
