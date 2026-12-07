<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the stable system key used by the header and footer to find
     * structural menu roots, then backfill it on existing rows.
     *
     * The key is a system identifier, never a display label: matching is
     * by location plus resolved URL, never by label, because the same
     * label and URL exist in both locations. The hasColumn guard makes
     * the column add safe to re-run after a half-applied failure, and
     * the backfill skips any key that is already assigned, so a second
     * run changes nothing.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('navigation_items', 'key')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->string('key', 64)->nullable()->unique()->after('label');
            });
        }

        $this->backfillKeys();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('navigation_items', 'key')) {
            Schema::table('navigation_items', function (Blueprint $table) {
                $table->dropColumn('key');
            });
        }
    }

    /**
     * Assign keys to the structural roots, one row per key.
     *
     * Each target is a location plus a URL path. A row matches when it
     * is a live root in that location and either its URL is the path or it
     * links to the CMS page for that path, because page-linked roots
     * store no URL. When several rows match one target, only the
     * lowest-id row gets the key and the rest stay NULL. Admin-added
     * rows never match a target, so they keep a NULL key. On a fresh
     * database the table is empty and this does nothing: the seeder
     * creates rows with keys already set.
     *
     * The query builder is used throughout so the reserved word key
     * is quoted for the database; raw SQL without backticks would fail
     * on MySQL.
     */
    private function backfillKeys(): void
    {
        $targets = [
            ['header', '/projects', 'projects'],
            ['footer', '/projects', 'footer-projects'],
            ['header', '/about-us', 'about-us'],
            ['footer', '/about-us', 'company'],
            ['header', '/investors', 'investors'],
            ['footer', '/investors', 'footer-investors'],
            ['header', '/governance', 'governance'],
            ['footer', '/governance', 'footer-governance'],
            ['footer', '/privacy', 'legal'],
        ];

        foreach ($targets as [$location, $url, $key]) {
            if (DB::table('navigation_items')->where('key', $key)->exists()) {
                continue;
            }

            $slug = trim($url, '/');

            $rowId = DB::table('navigation_items')
                ->where('location', $location)
                ->whereNull('parent_id')
                ->whereNull('key')
                ->whereNull('deleted_at')
                ->where(function ($query) use ($url, $slug) {
                    $query->where('url', $url)
                        ->orWhereIn('page_id', function ($subquery) use ($slug) {
                            $subquery->select('id')->from('pages')->where('slug', $slug);
                        });
                })
                ->orderBy('id')
                ->value('id');

            if ($rowId !== null) {
                DB::table('navigation_items')->where('id', $rowId)->update(['key' => $key]);
            }
        }
    }
};
