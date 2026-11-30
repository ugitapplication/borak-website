<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move people and committees off the hardcoded LeadershipType /
     * CommitteeType enums onto the new taxonomy tables.
     *
     * The taxonomy rows are inserted here (idempotently, by slug) so the
     * backfill works on every database — a fresh install gets them from
     * this migration, an existing install keeps its rows, and the seeders
     * converge on the same slugs afterwards. Slugs match the old enum
     * values exactly, so the mapping below is a 1:1 rename.
     */
    public function up(): void
    {
        foreach ($this->groups() as $group) {
            if (! DB::table('leadership_groups')->where('slug', $group['slug'])->exists()) {
                DB::table('leadership_groups')->insert(array_merge($group, ['created_at' => now(), 'updated_at' => now()]));
            }
        }

        foreach ($this->types() as $type) {
            if (! DB::table('committee_types')->where('slug', $type['slug'])->exists()) {
                DB::table('committee_types')->insert(array_merge($type, ['created_at' => now(), 'updated_at' => now()]));
            }
        }

        Schema::table('people', function (Blueprint $table): void {
            $table->foreignId('leadership_group_id')->nullable()->after('position_title')->constrained('leadership_groups')->nullOnDelete();
        });

        Schema::table('committees', function (Blueprint $table): void {
            $table->foreignId('committee_type_id')->nullable()->after('slug')->constrained('committee_types')->nullOnDelete();
        });

        $groupIds = DB::table('leadership_groups')->pluck('id', 'slug')->all();
        foreach ($groupIds as $slug => $id) {
            DB::table('people')->where('leadership_type', $slug)->update(['leadership_group_id' => $id]);
        }

        $typeIds = DB::table('committee_types')->pluck('id', 'slug')->all();
        foreach ($typeIds as $slug => $id) {
            DB::table('committees')->where('type', $slug)->update(['committee_type_id' => $id]);
        }

        // Any row whose old value matched nothing keeps a null FK; the
        // application treats a missing group as the Board group (see
        // Person::groupOrBoard) so no public page breaks on stale data.
        // The old columns and their indexes go away only after the copy.
        Schema::table('people', function (Blueprint $table): void {
            $table->dropIndex(['leadership_type', 'display_order']);
            $table->dropColumn('leadership_type');
            $table->index(['leadership_group_id', 'display_order']);
        });

        Schema::table('committees', function (Blueprint $table): void {
            $table->dropIndex(['type']);
            $table->dropIndex(['type', 'display_order']);
            $table->dropColumn('type');
            $table->index(['committee_type_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            $table->string('leadership_type', 32)->default('board');
        });

        Schema::table('committees', function (Blueprint $table): void {
            $table->string('type', 32)->index();
        });

        $groupSlugs = DB::table('leadership_groups')->pluck('slug', 'id')->all();
        foreach ($groupSlugs as $id => $slug) {
            DB::table('people')->where('leadership_group_id', $id)->update(['leadership_type' => $slug]);
        }

        $typeSlugs = DB::table('committee_types')->pluck('slug', 'id')->all();
        foreach ($typeSlugs as $id => $slug) {
            DB::table('committees')->where('committee_type_id', $id)->update(['type' => $slug]);
        }

        Schema::table('people', function (Blueprint $table): void {
            $table->dropIndex(['leadership_group_id', 'display_order']);
            $table->dropForeign(['leadership_group_id']);
            $table->dropColumn('leadership_group_id');
            $table->index(['leadership_type', 'display_order']);
        });

        Schema::table('committees', function (Blueprint $table): void {
            $table->dropIndex(['committee_type_id', 'display_order']);
            $table->dropForeign(['committee_type_id']);
            $table->dropColumn('committee_type_id');
            $table->index(['type', 'display_order']);
        });

        Schema::dropIfExists('leadership_groups');
        Schema::dropIfExists('committee_types');
    }

    /**
     * @return array<int, array{slug: string, name: string, description: string|null, sort_order: int, is_active: bool, is_board: bool}>
     */
    private function groups(): array
    {
        return [
            ['slug' => 'board', 'name' => 'Board of Directors', 'description' => null, 'sort_order' => 10, 'is_active' => true, 'is_board' => true],
            ['slug' => 'executive', 'name' => 'Executive Management', 'description' => null, 'sort_order' => 20, 'is_active' => true, 'is_board' => false],
            ['slug' => 'advisor', 'name' => 'Advisor', 'description' => null, 'sort_order' => 30, 'is_active' => true, 'is_board' => false],
        ];
    }

    /**
     * @return array<int, array{slug: string, name: string, description: string|null, sort_order: int, is_active: bool}>
     */
    private function types(): array
    {
        return [
            ['slug' => 'audit', 'name' => 'Audit Committee', 'description' => null, 'sort_order' => 10, 'is_active' => true],
            ['slug' => 'nomination-remuneration', 'name' => 'Nomination & Remuneration Committee', 'description' => null, 'sort_order' => 20, 'is_active' => true],
            ['slug' => 'investment-risk', 'name' => 'Investment & Risk Management Committee', 'description' => null, 'sort_order' => 30, 'is_active' => true],
            ['slug' => 'csr-sustainability', 'name' => 'CSR & Sustainability Committee', 'description' => null, 'sort_order' => 40, 'is_active' => true],
        ];
    }
};
