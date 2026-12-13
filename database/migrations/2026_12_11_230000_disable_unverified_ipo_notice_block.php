<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time removal of the unverified IPO status claim from the homepage
 * notice strip.
 *
 * The sentence "IPO application/preparation is in progress." was never
 * confirmed by the Company Secretary, so it must not be live anywhere.
 * The investors hub card and the /investors/ipo status notice are
 * removed in code; the homepage notice strip carries the same sentence
 * as CMS block data, which only a data fix can reach.
 *
 * Only notice blocks whose body is exactly that sentence are disabled
 * (is_enabled = false) — nothing is deleted, and an admin can edit the
 * block and switch it back on once approved wording exists. Ids are
 * plucked before the update (never a same-table subquery inside an
 * UPDATE), and the step is a no-op when no such block exists, so the
 * migration is safe to re-run on either SQLite or MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('page_blocks')) {
            return;
        }

        $ids = DB::table('page_blocks')
            ->where('block_type', 'notice')
            ->where('is_enabled', true)
            ->get(['id', 'config'])
            ->filter(function (object $block): bool {
                $config = json_decode((string) $block->config, true);

                return is_array($config)
                    && trim((string) ($config['body'] ?? '')) === 'IPO application/preparation is in progress.';
            })
            ->pluck('id')
            ->all();

        if ($ids !== []) {
            DB::table('page_blocks')
                ->whereIn('id', $ids)
                ->update(['is_enabled' => false]);
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: re-enabling is an admin decision once
        // Company Secretary approved wording exists.
    }
};
