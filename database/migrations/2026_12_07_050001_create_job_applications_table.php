<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Job applications from the public Careers pages. The row is the
     * record: the CV lives on disk (local disk, never in the database
     * as a bytea) and is downloaded from the Filament inbox by an
     * admin holding job_applications.view. There is no mailer, so no
     * email is promised or sent — the inbox is the follow-up list.
     */
    public function up(): void
    {
        if (Schema::hasTable('job_applications')) {
            return;
        }

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();

            // Public reference shown to the applicant, for example
            // BRL-HR-7K2Q9A. Unique; generated in the model.
            $table->string('ref', 20)->unique();
            // Null for a general application (no specific role).
            $table->foreignId('job_id')->nullable()->constrained('career_jobs')->nullOnDelete();

            $table->string('name', 100);
            $table->string('email', 255);
            $table->string('phone', 30);
            $table->string('current_role', 150)->nullable();
            $table->string('current_company', 150)->nullable();
            // Years of experience, 0.5 steps (4,1 gives 999.9 max).
            $table->decimal('experience_years', 4, 1)->nullable();
            // Expected monthly salary in BDT, as the applicant typed it.
            $table->unsignedInteger('expected_salary')->nullable();
            $table->string('notice_period', 50)->nullable();
            // LinkedIn or portfolio URL; must start with https://.
            $table->string('profile_url', 255)->nullable();
            $table->text('cover_note')->nullable();

            // CV on the local disk, for example
            // job-applications/BRL-HR-7K2Q9A/cv.pdf. The original file
            // name and size are kept for the inbox display.
            $table->string('cv_path', 255);
            $table->string('cv_original_name', 255);
            $table->unsignedInteger('cv_size');

            // The applicant agreed to be contacted about this
            // application. The consent text carries no retention
            // period until HR/legal confirms one.
            $table->boolean('consent')->default(false);

            $table->string('status', 20)->default('new');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('job_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
