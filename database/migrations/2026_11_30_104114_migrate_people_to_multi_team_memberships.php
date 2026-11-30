<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One person, many teams: a leadership record used to carry a single
 * leadership_group_id, so the same person had to be created two or three
 * times to appear in several teams (Board + Management Team + a committee).
 * Memberships move to a pivot — leadership_group_person, following the
 * committee_person pattern — with the title the person holds IN THAT
 * TEAM (designation), a per-team order, and exactly one primary team.
 *
 * Existing memberships are backfilled from the old column (designation =
 * the person's position_title, primary), then the column is dropped.
 * Two per-person fields arrive with the same migration: representing
 * (the entity a nominated director represents) and credentials (letters
 * after the name, e.g. FCA, FCS).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leadership_group_person', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('leadership_group_id')->constrained('leadership_groups')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();

            $table->string('designation', 150)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->unique(['person_id', 'leadership_group_id']);
            $table->index(['person_id', 'display_order']);
        });

        Schema::table('people', function (Blueprint $table): void {
            $table->string('representing', 150)->nullable()->after('position_title');
            $table->string('credentials', 150)->nullable()->after('representing');
        });

        DB::table('people')
            ->whereNotNull('leadership_group_id')
            ->orderBy('id')
            ->each(function (object $person): void {
                DB::table('leadership_group_person')->insert([
                    'leadership_group_id' => $person->leadership_group_id,
                    'person_id' => $person->id,
                    'designation' => $person->position_title,
                    'display_order' => $person->display_order ?? 0,
                    'is_primary' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        // Every committee chair gains a pivot row for the committee they
        // chair, so their displayed role always comes from admin-entered
        // pivot data — never from a hardcoded label. Chairs already in the
        // pivot keep the role they have.
        DB::table('committees')
            ->whereNotNull('chair_person_id')
            ->orderBy('id')
            ->each(function (object $committee): void {
                $exists = DB::table('committee_person')
                    ->where('committee_id', $committee->id)
                    ->where('person_id', $committee->chair_person_id)
                    ->exists();

                if (! $exists) {
                    DB::table('committee_person')->insert([
                        'committee_id' => $committee->id,
                        'person_id' => $committee->chair_person_id,
                        'role' => 'Chairperson',
                        'display_order' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        Schema::table('people', function (Blueprint $table): void {
            $table->dropIndex(['leadership_group_id', 'display_order']);
            $table->dropForeign(['leadership_group_id']);
            $table->dropColumn('leadership_group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            $table->foreignId('leadership_group_id')->nullable()->after('position_title')->constrained('leadership_groups')->nullOnDelete();
            $table->index(['leadership_group_id', 'display_order']);
        });

        DB::table('leadership_group_person')
            ->where('is_primary', true)
            ->orderBy('person_id')
            ->each(function (object $membership): void {
                DB::table('people')
                    ->where('id', $membership->person_id)
                    ->update(['leadership_group_id' => $membership->leadership_group_id]);
            });

        Schema::table('people', function (Blueprint $table): void {
            $table->dropColumn(['representing', 'credentials']);
        });

        Schema::dropIfExists('leadership_group_person');
    }
};
