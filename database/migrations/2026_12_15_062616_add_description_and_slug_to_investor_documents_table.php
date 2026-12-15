<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('investor_documents')) {
            return;
        }

        Schema::table('investor_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('investor_documents', 'description')) {
                $table->longText('description')->nullable()->after('summary');
            }

            if (! Schema::hasColumn('investor_documents', 'slug')) {
                $table->string('slug', 255)->nullable()->after('title');
            }
        });

        $this->backfillSlugs();

        if (! $this->slugIndexExists()) {
            Schema::table('investor_documents', function (Blueprint $table): void {
                $table->unique('slug');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('investor_documents')) {
            return;
        }

        Schema::table('investor_documents', function (Blueprint $table): void {
            if ($this->slugIndexExists()) {
                $table->dropUnique('investor_documents_slug_unique');
            }

            if (Schema::hasColumn('investor_documents', 'slug')) {
                $table->dropColumn('slug');
            }

            if (Schema::hasColumn('investor_documents', 'description')) {
                $table->dropColumn('description');
            }
        });
    }

    private function backfillSlugs(): void
    {
        $documents = DB::table('investor_documents')
            ->whereNull('slug')
            ->orderBy('id')
            ->get(['id', 'title']);

        $used = DB::table('investor_documents')
            ->whereNotNull('slug')
            ->pluck('slug')
            ->all();

        foreach ($documents as $document) {
            $base = Str::slug((string) $document->title);

            if ($base === '') {
                $base = 'document-'.$document->id;
            }

            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $used, true)) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $used[] = $slug;

            DB::table('investor_documents')
                ->where('id', $document->id)
                ->update(['slug' => $slug]);
        }
    }

    private function slugIndexExists(): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return (bool) $connection->selectOne(
                "SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = 'investor_documents_slug_unique'"
            );
        }

        return (bool) $connection->selectOne(
            "SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'investor_documents' AND index_name = 'investor_documents_slug_unique'"
        );
    }
};
