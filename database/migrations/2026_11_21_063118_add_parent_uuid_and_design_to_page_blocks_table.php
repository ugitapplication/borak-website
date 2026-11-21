<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add parent_uuid (self-referencing tree link) and design (design tokens)
     * to page_blocks for the Visual Editor nested document model.
     *
     * Existing flat blocks get NULL parent_uuid and NULL design, so legacy
     * pages are unaffected.
     */
    public function up(): void
    {
        Schema::table('page_blocks', function (Blueprint $table): void {
            $table->uuid('parent_uuid')->nullable()->after('uuid');
            $table->foreign('parent_uuid')->references('uuid')->on('page_blocks')->nullOnDelete();
            $table->json('design')->nullable()->after('config');
            $table->index('parent_uuid', 'page_blocks_parent_uuid_idx');
            $table->index(['page_id', 'parent_uuid'], 'page_blocks_page_parent_idx');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('page_blocks', function (Blueprint $table): void {
            $table->dropForeign(['parent_uuid']);
            $table->dropIndex('page_blocks_parent_uuid_idx');
            $table->dropIndex('page_blocks_page_parent_idx');
            $table->dropColumn(['parent_uuid', 'design']);
        });
    }
};
