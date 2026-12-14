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
        if (! Schema::hasColumn('committee_types', 'slug')) {
            return;
        }

        $dropIndex = Schema::hasIndex('committee_types', 'committee_types_slug_unique');

        Schema::table('committee_types', function (Blueprint $table) use ($dropIndex) {
            if ($dropIndex) {
                $table->dropUnique('committee_types_slug_unique');
            }

            $table->dropColumn('slug');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('committee_types', 'slug')) {
            return;
        }

        Schema::table('committee_types', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        DB::table('committee_types')->orderBy('id')->each(function (object $type): void {
            DB::table('committee_types')
                ->where('id', $type->id)
                ->update(['slug' => Str::slug((string) $type->name)]);
        });
    }
};
