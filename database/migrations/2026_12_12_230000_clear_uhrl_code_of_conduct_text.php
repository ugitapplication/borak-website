<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Another company's Code of Conduct copy reached a governance
     * record on a live machine: a statement beginning "Code of Conduct
     * of Unique Hotel & Resorts PLC ...". It is not Borak content and
     * must never render on the public site. This clears only the text
     * that carries the other company's name — the statement, the
     * framework text, and any topic rows mentioning it. Every other
     * row is left untouched, including genuine Borak text that never
     * mentions that name.
     *
     * The marker is "Unique Hotel" rather than the full company name
     * so it also matches the HTML-escaped form ("Unique Hotel &amp;
     * Resorts") a rich-text editor stores.
     */
    public function up(): void
    {
        if (! Schema::hasTable('governance_contents')) {
            return;
        }

        foreach (['statement', 'framework_text'] as $column) {
            if (! Schema::hasColumn('governance_contents', $column)) {
                continue;
            }

            DB::table('governance_contents')
                ->where($column, 'like', '%Unique Hotel%')
                ->update([$column => null]);
        }

        if (! Schema::hasColumn('governance_contents', 'topics')) {
            return;
        }

        $rows = DB::table('governance_contents')
            ->where('topics', 'like', '%Unique Hotel%')
            ->get(['id', 'topics']);

        foreach ($rows as $row) {
            $topics = json_decode((string) $row->topics, true);

            if (! is_array($topics)) {
                continue;
            }

            $kept = array_values(array_filter($topics, function (mixed $topic): bool {
                if (! is_array($topic)) {
                    return false;
                }

                $haystack = (string) ($topic['title'] ?? '').' '.(string) ($topic['summary'] ?? '');

                return stripos($haystack, 'Unique Hotel') === false;
            }));

            DB::table('governance_contents')
                ->where('id', $row->id)
                ->update(['topics' => json_encode($kept)]);
        }
    }

    public function down(): void
    {
        // No-op: the cleared copy belongs to another company and must
        // never be restored.
    }
};
