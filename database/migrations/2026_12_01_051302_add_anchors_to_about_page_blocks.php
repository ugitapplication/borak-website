<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Give the About page's sections stable anchor ids so the header mega
 * menu can link straight to them (Vision & Mission, Core Values, the
 * Company Charter, and the two leader messages).
 *
 * The block types gained an `anchor_id` field in this batch and the
 * seeder sets it for fresh installs; this migration covers the blocks
 * already stored in the database. It only fills an empty anchor — an
 * editor-chosen anchor is never overwritten — and it is a no-op when
 * the About page does not exist yet.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $anchors = [
        'Our Values' => 'core-values',
        'Vision and Mission' => 'vision-mission',
        'Company Charter' => 'company-charter',
        'Message from the Chairperson' => 'message-chairperson',
        'Message from the MD' => 'message-md',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasTable('page_blocks')) {
            return;
        }

        $pageId = DB::table('pages')->where('slug', 'about-us')->value('id');

        if ($pageId === null) {
            return;
        }

        $blocks = DB::table('page_blocks')
            ->where('page_id', $pageId)
            ->whereIn('label', array_keys($this->anchors))
            ->get(['id', 'label', 'config']);

        foreach ($blocks as $block) {
            $config = is_string($block->config)
                ? json_decode($block->config, true)
                : (array) $block->config;

            if (! is_array($config) || filled($config['anchor_id'] ?? null)) {
                continue;
            }

            $config['anchor_id'] = $this->anchors[$block->label];

            DB::table('page_blocks')
                ->where('id', $block->id)
                ->update(['config' => json_encode($config)]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasTable('page_blocks')) {
            return;
        }

        $pageId = DB::table('pages')->where('slug', 'about-us')->value('id');

        if ($pageId === null) {
            return;
        }

        $blocks = DB::table('page_blocks')
            ->where('page_id', $pageId)
            ->whereIn('label', array_keys($this->anchors))
            ->get(['id', 'label', 'config']);

        foreach ($blocks as $block) {
            $config = is_string($block->config)
                ? json_decode($block->config, true)
                : (array) $block->config;

            if (! is_array($config) || ($config['anchor_id'] ?? null) !== $this->anchors[$block->label]) {
                continue;
            }

            unset($config['anchor_id']);

            DB::table('page_blocks')
                ->where('id', $block->id)
                ->update(['config' => json_encode($config)]);
        }
    }
};
