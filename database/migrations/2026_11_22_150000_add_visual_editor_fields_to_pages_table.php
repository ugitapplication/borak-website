<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 (visual editor merge): page-level settings carried by the merged
 * editor (design tokens per page) and the Open Graph image.
 *
 * `meta_title` / `meta_description` already exist on pages and cover the
 * SEO title; no `seo_title` column is added. `settings` is a JSON bag so
 * future editor settings do not need another migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->json('settings')->nullable()->after('content');
            $table->foreignId('og_image_id')->nullable()->after('settings')
                ->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropForeign(['og_image_id']);
            $table->dropColumn(['settings', 'og_image_id']);
        });
    }
};
