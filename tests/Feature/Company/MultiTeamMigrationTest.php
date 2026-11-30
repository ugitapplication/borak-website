<?php

namespace Tests\Feature\Company;

use App\Models\Committee;
use App\Models\LeadershipGroup;
use App\Models\Person;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regression coverage for the multi-team migration
 * (2026_11_30_104114): on MySQL its first version failed with error 1553
 * because it dropped the composite index before the foreign key, and
 * MySQL DDL auto-commits — so the pivot table, the new columns and the
 * backfilled rows were already in place while the migration was recorded
 * as not run. up() must therefore finish a half-applied run without
 * duplicating anything.
 */
class MultiTeamMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_backfills_memberships_and_drops_the_single_group_column(): void
    {
        [$group, $person] = $this->rebuildPreMigrationState();

        $committee = Committee::factory()->create(['chair_person_id' => $person->id]);

        $this->runMigration();

        $this->assertDatabaseHas('leadership_group_person', [
            'person_id' => $person->id,
            'leadership_group_id' => $group->id,
            'designation' => $person->position_title,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('committee_person', [
            'committee_id' => $committee->id,
            'person_id' => $person->id,
            'role' => 'Chairperson',
        ]);
        $this->assertFalse(Schema::hasColumn('people', 'leadership_group_id'));
        $this->assertTrue(Schema::hasColumn('people', 'representing'));
        $this->assertTrue(Schema::hasColumn('people', 'credentials'));
    }

    public function test_migration_completes_a_half_applied_run_without_duplicating_rows(): void
    {
        [$group, $person] = $this->rebuildPreMigrationState();

        $this->runMigration();

        // The failed run left the pivot and its rows behind but never
        // dropped the old column: put the column back with the person's
        // group still on it, exactly as the MySQL failure left it.
        Schema::table('people', function (Blueprint $table): void {
            $table->foreignId('leadership_group_id')->nullable()->after('position_title')->constrained('leadership_groups')->nullOnDelete();
            $table->index(['leadership_group_id', 'display_order']);
        });

        DB::table('people')->where('id', $person->id)->update(['leadership_group_id' => $group->id]);

        $this->runMigration();

        $this->assertEquals(1, DB::table('leadership_group_person')->where('person_id', $person->id)->count());
        $this->assertFalse(Schema::hasColumn('people', 'leadership_group_id'));
    }

    /**
     * @return array{0: LeadershipGroup, 1: Person}
     */
    private function rebuildPreMigrationState(): array
    {
        // The taxonomy migration already seeds the Board group; reuse it
        // instead of creating a second row with the same slug.
        $group = LeadershipGroup::where('slug', 'board')->firstOrFail();
        $person = Person::factory()->create(['position_title' => 'Managing Director']);

        Schema::table('people', function (Blueprint $table): void {
            $table->foreignId('leadership_group_id')->nullable()->after('position_title')->constrained('leadership_groups')->nullOnDelete();
            $table->index(['leadership_group_id', 'display_order']);
        });

        DB::table('people')->where('id', $person->id)->update(['leadership_group_id' => $group->id]);

        return [$group, $person];
    }

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_11_30_104114_migrate_people_to_multi_team_memberships.php');

        $migration->up();
    }
}
