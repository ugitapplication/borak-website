<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Open roles HR manages from the Filament admin. The public Careers
     * page lists only rows that are published, open, and not past
     * their deadline. The table ships empty — HR adds real roles; no
     * seed jobs exist anywhere (the prototype jobs were all dummy).
     *
     * The table is `career_jobs`, not `jobs`: Laravel's queue owns
     * the `jobs` table, and a careers table with that name would
     * collide with it.
     */
    public function up(): void
    {
        if (Schema::hasTable('career_jobs')) {
            return;
        }

        Schema::create('career_jobs', function (Blueprint $table) {
            $table->id();

            $table->string('title', 150);
            $table->string('slug', 160)->unique();
            $table->string('department', 100);
            $table->string('location', 150);
            $table->string('type', 20);
            // Free text HR types, for example "3-5 years". No invented
            // format is imposed; the listing prints it as entered.
            $table->string('experience', 100)->nullable();
            // Monthly salary in BDT. Both nullable: the salary cell
            // renders only when HR entered a real figure for the job.
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->text('summary');
            // One item per line; the detail page renders each line as a
            // numbered list item.
            $table->longText('responsibilities');
            $table->longText('requirements');
            $table->longText('nice_to_have')->nullable();
            $table->unsignedSmallInteger('vacancies')->default(1);
            // A real date HR picks, or null for a rolling vacancy.
            // Deadlines are never computed from "now + N days".
            $table->date('deadline')->nullable();
            // Two-tier publish (D1): only an actor holding
            // jobs.publish can flip a job to published.
            $table->boolean('is_published')->default(false);
            // HR can pause applications on a published role without
            // unpublishing it.
            $table->boolean('is_open')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'is_open', 'deadline']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('career_jobs');
    }
};
